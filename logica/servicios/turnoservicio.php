<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use DateTime;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\ITurnoServicio;
use KineDates\Logica\Modelos\AccionHistorial;
use KineDates\Logica\Modelos\EstadoTurno;
use KineDates\Logica\Modelos\HistorialTurno;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Rol;
use KineDates\Logica\Modelos\Turno;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IDisponibilidadRepositorio;
use KineDates\Persistencia\Interfaces\ITurnoRepositorio;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;

//Reglas de los turnos (modulo 4) y su historial.
//La entidad Turno valida sus datos y las transiciones de estado; aca se controlan permisos, pertenencia,
//que el horario exista en la disponibilidad y este libre, y se deja el registro en el historial.
class TurnoServicio implements ITurnoServicio {

    private ITurnoRepositorio $turnos;
    private IUsuarioRepositorio $usuarios;
    private IDisponibilidadRepositorio $disponibilidades;

    public function __construct(ITurnoRepositorio $turnos, IUsuarioRepositorio $usuarios, IDisponibilidadRepositorio $disponibilidades) {
        $this->turnos = $turnos;
        $this->usuarios = $usuarios;
        $this->disponibilidades = $disponibilidades;
    }

    public function reservarTurno(Usuario $actor, int $id_profesional, int $id_especialidad, string $fecha, string $hora, string $motivo): Turno {
        $this->exigir($actor, Permiso::RESERVAR_TURNO, 'reservar turnos');

        //Al crear el objeto la entidad valida fecha, hora y motivo
        $turno = new Turno(null, $fecha, $hora, $motivo, $actor->getId_usuario(), $id_profesional, $id_especialidad);

        if (!$turno->esFuturo()) {
            throw new ValidacionException('El turno tiene que ser en una fecha y hora futuras.');
        }

        $profesional = $this->usuarios->buscarPorId($id_profesional);
        if (!($profesional instanceof Profesional) || !$profesional->estaActivo()) {
            throw new ValidacionException('El profesional no existe o no está disponible.');
        }
        $atiende = false;
        foreach ($profesional->getEspecialidades() as $especialidad) {
            if ($especialidad->getId_especialidad() == $id_especialidad && $especialidad->estaActiva()) {
                $atiende = true;
            }
        }
        if (!$atiende) {
            throw new ValidacionException('El profesional no atiende esa especialidad.');
        }

        $this->controlarHorario($turno, null);

        $this->turnos->ejecutarEnTransaccion(function () use ($turno, $actor) {
            $this->turnos->guardar($turno);
            $this->turnos->guardarHistorial(new HistorialTurno(null, AccionHistorial::CREACION, null, null, null, $turno->getId_turno(), $actor->getId_usuario(), null, $turno->getId_estado_turno()));
        });

        return $turno;
    }

    public function horariosLibres(Usuario $actor, int $id_profesional, string $fecha): array {
        $this->exigir($actor, Permiso::RESERVAR_TURNO, 'consultar horarios');
        return $this->calcularLibres($id_profesional, $fecha);
    }

    //Igual que horariosLibres pero para quien reprograma (paciente o profesional)
    public function horariosLibresParaReprogramar(Usuario $actor, int $id_profesional, string $fecha): array {
        $this->exigir($actor, Permiso::REPROGRAMAR_TURNO, 'consultar horarios');
        return $this->calcularLibres($id_profesional, $fecha);
    }

    private function calcularLibres(int $id_profesional, string $fecha): array {
        $dia = $this->validarFecha($fecha);
        $ocupadas = $this->turnos->horasOcupadas($id_profesional, $fecha);
        $libres = array();

        foreach ($this->disponibilidades->listarPorProfesional($id_profesional) as $disponibilidad) {
            if ($disponibilidad->getDia_semana() !== $dia) {
                continue;
            }
            foreach ($disponibilidad->generarHorarios() as $hora) {
                if (!in_array($hora, $ocupadas, true) && strtotime($fecha . ' ' . $hora) > time()) {
                    $libres[] = $hora;
                }
            }
        }

        sort($libres);
        return $libres;
    }

    public function listarTurnos(Usuario $actor): array {
        $this->exigirConsulta($actor, Permiso::CONSULTAR_TURNOS);
        list($id_paciente, $id_profesional) = $this->alcance($actor);
        return $this->turnos->listarDetalle($id_paciente, $id_profesional);
    }

    public function listarHistorial(Usuario $actor): array {
        $this->exigirConsulta($actor, Permiso::CONSULTAR_HISTORIAL);
        list($id_paciente, $id_profesional) = $this->alcance($actor);
        return $this->turnos->listarHistorial($id_paciente, $id_profesional);
    }

    public function buscarTurno(Usuario $actor, int $id_turno): ?Turno {
        $turno = $this->turnos->buscarPorId($id_turno);

        if ($turno === null) {
            return null;
        }
        //Si el turno no es suyo, para el usuario es como si no existiera
        return $this->puedeVer($actor, $turno) ? $turno : null;
    }

    public function cancelarTurno(Usuario $actor, int $id_turno): void {
        $this->exigir($actor, Permiso::CANCELAR_TURNO, 'cancelar turnos');
        $turno = $this->obtenerPropio($actor, $id_turno);

        $anterior = $turno->getId_estado_turno();
        $turno->cancelar();

        $this->guardarCambio($turno, new HistorialTurno(null, AccionHistorial::CANCELACION, null, null, null, $id_turno, $actor->getId_usuario(), $anterior, $turno->getId_estado_turno()));
    }

    public function reprogramarTurno(Usuario $actor, int $id_turno, string $nueva_fecha, string $nueva_hora): void {
        $this->exigir($actor, Permiso::REPROGRAMAR_TURNO, 'reprogramar turnos');
        $turno = $this->obtenerPropio($actor, $id_turno);

        $fecha_anterior = $turno->getFecha();
        $hora_anterior = $turno->getHora_inicio();

        $turno->reprogramar($nueva_fecha, $nueva_hora);

        if ($turno->getFecha() === $fecha_anterior && $turno->getHora_inicio() === $hora_anterior) {
            throw new ValidacionException('El nuevo horario es el mismo que el actual.');
        }
        if (!$turno->esFuturo()) {
            throw new ValidacionException('El nuevo horario tiene que ser futuro.');
        }
        $this->controlarHorario($turno, $id_turno);

        $this->guardarCambio($turno, new HistorialTurno(null, AccionHistorial::REPROGRAMACION, null, $fecha_anterior, $hora_anterior, $id_turno, $actor->getId_usuario(), null, $turno->getId_estado_turno()));
    }

    public function confirmarTurno(Usuario $actor, int $id_turno): void {
        $this->cambiarEstado($actor, $id_turno, EstadoTurno::CONFIRMADO);
    }

    public function marcarRealizado(Usuario $actor, int $id_turno): void {
        $this->cambiarEstado($actor, $id_turno, EstadoTurno::REALIZADO);
    }

    public function marcarAusente(Usuario $actor, int $id_turno): void {
        $this->cambiarEstado($actor, $id_turno, EstadoTurno::AUSENTE);
    }

    //AUXILIARES PRIVADOS
    private function cambiarEstado(Usuario $actor, int $id_turno, int $nuevo_estado): void {
        $this->exigir($actor, Permiso::ACTUALIZAR_ESTADO_TURNO, 'actualizar el estado de los turnos');
        $turno = $this->obtenerPropio($actor, $id_turno);

        //No se puede marcar como atendido (o ausente) un turno que todavia no empezo
        if (($nuevo_estado === EstadoTurno::REALIZADO || $nuevo_estado === EstadoTurno::AUSENTE) && $turno->esFuturo()) {
            throw new ValidacionException('El turno todavía no ocurrió: no se puede marcar como ' . strtolower(EstadoTurno::getNombre($nuevo_estado)) . '.');
        }

        $anterior = $turno->getId_estado_turno();
        $turno->cambiarEstado($nuevo_estado);

        $this->guardarCambio($turno, new HistorialTurno(null, AccionHistorial::CAMBIO_ESTADO, null, null, null, $id_turno, $actor->getId_usuario(), $anterior, $nuevo_estado));
    }

    //Actualiza el turno y deja el registro del historial en la misma transaccion
    private function guardarCambio(Turno $turno, HistorialTurno $registro): void {
        $this->turnos->ejecutarEnTransaccion(function () use ($turno, $registro) {
            $this->turnos->actualizar($turno);
            $this->turnos->guardarHistorial($registro);
        });
    }

    private function exigir(Usuario $actor, string $permiso, string $accion): void {
        if (!$actor->tienePermiso($permiso)) {
            throw new ValidacionException('No tenés permiso para ' . $accion . '.');
        }
        if (!$actor->estaActivo()) {
            throw new ValidacionException('Tu cuenta está desactivada.');
        }
    }

    //Ver turnos o historial: el paciente y el administrador con su permiso; el profesional con el de agenda
    private function exigirConsulta(Usuario $actor, string $permiso): void {
        if (!$actor->tienePermiso($permiso) && !$actor->tienePermiso(Permiso::CONSULTAR_AGENDA)) {
            throw new ValidacionException('No tenés permiso para ver los turnos.');
        }
    }

    //Que turnos puede ver cada rol: array(id_paciente|null, id_profesional|null)
    private function alcance(Usuario $actor): array {
        if ($actor->getRol() === Rol::PACIENTE) {
            return array($actor->getId_usuario(), null);
        }
        if ($actor->getRol() === Rol::PROFESIONAL) {
            return array(null, $actor->getId_usuario());
        }
        return array(null, null);
    }

    private function puedeVer(Usuario $actor, Turno $turno): bool {
        if ($actor->getRol() === Rol::PACIENTE) {
            return $turno->perteneceAPaciente($actor->getId_usuario());
        }
        if ($actor->getRol() === Rol::PROFESIONAL) {
            return $turno->perteneceAProfesional($actor->getId_usuario());
        }
        return $actor->tienePermiso(Permiso::CONSULTAR_TURNOS);
    }

    //Para modificar un turno hay que ser su paciente o su profesional (el administrador solo lo ve)
    private function obtenerPropio(Usuario $actor, int $id_turno): Turno {
        $turno = $this->turnos->buscarPorId($id_turno);

        if ($turno === null) {
            throw new ValidacionException('El turno no existe.');
        }
        $es_suyo = ($actor->getRol() === Rol::PACIENTE && $turno->perteneceAPaciente($actor->getId_usuario()))
            || ($actor->getRol() === Rol::PROFESIONAL && $turno->perteneceAProfesional($actor->getId_usuario()));
        if (!$es_suyo) {
            throw new ValidacionException('Ese turno no es tuyo.');
        }
        return $turno;
    }

    //El horario tiene que caer en una disponibilidad del profesional y no estar ocupado
    private function controlarHorario(Turno $turno, ?int $ignorar_id): void {
        $dia = $this->validarFecha($turno->getFecha());
        $existe = false;

        foreach ($this->disponibilidades->listarPorProfesional($turno->getId_profesional()) as $disponibilidad) {
            if ($disponibilidad->getDia_semana() === $dia && in_array($turno->getHora_inicio(), $disponibilidad->generarHorarios(), true)) {
                $existe = true;
            }
        }
        if (!$existe) {
            throw new ValidacionException('El profesional no atiende en ese día y horario.');
        }
        if ($this->turnos->existeTurnoActivo($turno->getId_profesional(), $turno->getFecha(), $turno->getHora_inicio(), $ignorar_id)) {
            throw new ValidacionException('Ese horario ya está ocupado.');
        }
    }

    //Devuelve el dia de la semana (1 lunes ... 7 domingo) de una fecha AAAA-MM-DD
    private function validarFecha(string $fecha): int {
        $objeto = DateTime::createFromFormat('Y-m-d', $fecha);
        if ($objeto === false || $objeto->format('Y-m-d') !== $fecha) {
            throw new ValidacionException('La fecha no es válida (formato AAAA-MM-DD).');
        }
        return (int)$objeto->format('N');
    }

}