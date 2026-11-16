<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IDisponibilidadServicio;
use KineDates\Logica\Modelos\Disponibilidad;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IDisponibilidadRepositorio;
use KineDates\Persistencia\Interfaces\ITurnoRepositorio;

//Reglas de la disponibilidad horaria (modulo 3).
//La entidad valida dia, horas y duracion; aca se controla el permiso, que sea del profesional y que no se superponga.
class DisponibilidadServicio implements IDisponibilidadServicio {

    private IDisponibilidadRepositorio $repositorio;
    private ITurnoRepositorio $turnos;

    //Recibe tambien los turnos para no dejar turnos reservados sin horario de atencion
    public function __construct(IDisponibilidadRepositorio $repositorio, ITurnoRepositorio $turnos) {
        $this->repositorio = $repositorio;
        $this->turnos = $turnos;
    }

    public function registrarDisponibilidad(Usuario $actor, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): Disponibilidad {
        $this->exigirProfesionalActivo($actor);

        //Al crear el objeto la entidad valida los datos
        $disponibilidad = new Disponibilidad(null, $dia_semana, $hora_inicio, $hora_fin, $duracion_turno, $actor->getId_usuario());

        $this->controlarSuperposicion($disponibilidad, null);

        $this->repositorio->guardar($disponibilidad);
        return $disponibilidad;
    }

    public function registrarDisponibilidades(Usuario $actor, array $dias, string $hora_inicio, string $hora_fin, int $duracion_turno): int {
        $this->exigirProfesionalActivo($actor);

        $dias = array_values(array_unique(array_map('intval', $dias)));
        if (count($dias) === 0) {
            throw new ValidacionException('Elegí al menos un día de la semana.');
        }

        //Primero se arman y controlan todas; recien despues se guarda (todo o nada)
        $nuevas = array();
        foreach ($dias as $dia) {
            $disponibilidad = new Disponibilidad(null, $dia, $hora_inicio, $hora_fin, $duracion_turno, $actor->getId_usuario());
            $this->controlarSuperposicion($disponibilidad, null);
            $nuevas[] = $disponibilidad;
        }

        foreach ($nuevas as $disponibilidad) {
            $this->repositorio->guardar($disponibilidad);
        }
        return count($nuevas);
    }

    public function modificarDisponibilidad(Usuario $actor, int $id_disponibilidad, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): void {
        $this->exigirProfesionalActivo($actor);

        $disponibilidad = $this->obtenerPropia($actor, $id_disponibilidad);

        //Turnos activos que hoy usan este bloque (se calculan antes de cambiarlo)
        $afectados = $this->turnosDelBloque($disponibilidad);

        $disponibilidad->setDia_semana($dia_semana);
        $disponibilidad->setHorario($hora_inicio, $hora_fin, $duracion_turno);

        //Cada uno de esos turnos tiene que seguir cayendo en un horario del bloque modificado
        foreach ($afectados as $turno) {
            $mismo_dia = (int)date('N', strtotime($turno->getFecha())) === $disponibilidad->getDia_semana();
            if (!$mismo_dia || !in_array($turno->getHora_inicio(), $disponibilidad->generarHorarios(), true)) {
                throw new ValidacionException('No se puede modificar: el turno del ' . $turno->getFecha() . ' a las ' . $turno->getHora_inicio() . ' quedaría fuera del nuevo horario. Cancelalo o reprogramalo primero.');
            }
        }

        $this->controlarSuperposicion($disponibilidad, $id_disponibilidad);

        $this->repositorio->actualizar($disponibilidad);
    }

    public function eliminarDisponibilidad(Usuario $actor, int $id_disponibilidad): void {
        $this->exigirProfesionalActivo($actor);

        $disponibilidad = $this->obtenerPropia($actor, $id_disponibilidad);

        $afectados = $this->turnosDelBloque($disponibilidad);
        if (count($afectados) > 0) {
            throw new ValidacionException('No se puede eliminar: hay ' . count($afectados) . ' turno(s) pendiente(s) o confirmado(s) en este horario. Cancelalos o reprogramalos primero.');
        }

        $this->repositorio->eliminar($id_disponibilidad);
    }

    //Las ve el propio profesional, o un paciente que quiere reservar
    public function listarDisponibilidades(Usuario $actor, int $id_profesional): array {
        $es_el_profesional = $actor->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD) && $actor->getId_usuario() === $id_profesional;

        if (!$es_el_profesional && !$actor->tienePermiso(Permiso::CONSULTAR_DISPONIBILIDAD)) {
            throw new ValidacionException('No tenés permiso para ver la disponibilidad.');
        }

        return $this->repositorio->listarPorProfesional($id_profesional);
    }

    //AUXILIARES PRIVADOS
    private function exigirProfesionalActivo(Usuario $actor): void {
        if (!$actor->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD)) {
            throw new ValidacionException('No tenés permiso para gestionar la disponibilidad.');
        }
        if (!$actor->estaActivo()) {
            throw new ValidacionException('Tu cuenta está desactivada.');
        }
    }

    //Un profesional solo puede tocar sus propias disponibilidades
    private function obtenerPropia(Usuario $actor, int $id_disponibilidad): Disponibilidad {
        $disponibilidad = $this->repositorio->buscarPorId($id_disponibilidad);

        if ($disponibilidad === null) {
            throw new ValidacionException('La disponibilidad no existe.');
        }
        if ($disponibilidad->getId_profesional() !== $actor->getId_usuario()) {
            throw new ValidacionException('No podés modificar la disponibilidad de otro profesional.');
        }
        return $disponibilidad;
    }

    //Turnos activos futuros del profesional que caen en un bloque (mismo dia de la semana y una de sus horas)
    private function turnosDelBloque(Disponibilidad $disponibilidad): array {
        $horas = $disponibilidad->generarHorarios();
        $afectados = array();

        foreach ($this->turnos->listarActivosFuturos($disponibilidad->getId_profesional()) as $turno) {
            if ((int)date('N', strtotime($turno->getFecha())) === $disponibilidad->getDia_semana() && in_array($turno->getHora_inicio(), $horas, true) && $turno->esFuturo()) {
                $afectados[] = $turno;
            }
        }
        return $afectados;
    }

    //Compara contra las demas del profesional (ignorando la que se esta modificando)
    private function controlarSuperposicion(Disponibilidad $nueva, ?int $ignorar_id): void {
        foreach ($this->repositorio->listarPorProfesional($nueva->getId_profesional()) as $existente) {
            if ($ignorar_id !== null && $existente->getId_disponibilidad() === $ignorar_id) {
                continue;
            }
            if ($nueva->seSuperponeCon($existente)) {
                throw new ValidacionException('Se superpone con otra disponibilidad del ' . $existente->getNombreDia() . ' (' . $existente->getHora_inicio() . ' a ' . $existente->getHora_fin() . ').');
            }
        }
    }

}