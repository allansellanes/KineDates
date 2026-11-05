<?php
namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Turno {

    private $id_turno;
    private $fecha;
    private $hora_inicio;
    private $motivo_consulta;
    private $id_paciente;
    private $id_profesional;
    private $id_especialidad;
    private $id_estado_turno;

    //CONSTRUCTOR
    //Un turno nuevo arranca Pendiente. Al cargarlo de la base se pasa el estado que tenia.
    public function __construct($id_turno, $fecha, $hora_inicio, $motivo_consulta, $id_paciente, $id_profesional, $id_especialidad, $id_estado_turno = EstadoTurno::PENDIENTE) {
        $this->id_turno = $id_turno;

        //Se usan los setters para que las validaciones corran siempre
        $this->setFecha($fecha);
        $this->setHora_inicio($hora_inicio);
        $this->setMotivo_consulta($motivo_consulta);
        $this->setId_paciente($id_paciente);
        $this->setId_profesional($id_profesional);
        $this->setId_especialidad($id_especialidad);

        if (!EstadoTurno::esValido($id_estado_turno)) {
            throw new ValidacionException('El estado del turno no es válido.');
        }
        $this->id_estado_turno = (int)$id_estado_turno;
    }

    //GETTERS
    public function getId_turno() {
        return $this->id_turno;
    }

    public function getFecha() {
        return $this->fecha;
    }

    public function getHora_inicio() {
        return $this->hora_inicio;
    }

    public function getMotivo_consulta() {
        return $this->motivo_consulta;
    }

    public function getId_paciente() {
        return $this->id_paciente;
    }

    public function getId_profesional() {
        return $this->id_profesional;
    }

    public function getId_especialidad() {
        return $this->id_especialidad;
    }

    public function getId_estado_turno() {
        return $this->id_estado_turno;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_turno($id_turno) {
        if ($this->id_turno !== null) {
            throw new ValidacionException('El turno ya tiene un id asignado.');
        }
        if ($id_turno <= 0) {
            throw new ValidacionException('El id de turno no es válido.');
        }
        $this->id_turno = $id_turno;
    }

    //Formato AAAA-MM-DD. Que la fecha no sea pasada NO se controla aca (hay turnos viejos en el historial):
    //lo controla el servicio al reservar, con esFuturo()
    public function setFecha($fecha) {
        $fecha = trim((string)$fecha);

        if ($fecha === '') {
            throw new ValidacionException('La fecha es obligatoria.');
        }
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $fecha, $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
            throw new ValidacionException('La fecha no es válida (formato AAAA-MM-DD).');
        }

        $this->fecha = $fecha;
    }

    //Acepta "9:00", "09:00" o "09:00:00" (asi viene un TIME de la base) y lo deja como "09:00"
    public function setHora_inicio($hora_inicio) {
        $hora_inicio = trim((string)$hora_inicio);

        if ($hora_inicio === '') {
            throw new ValidacionException('La hora es obligatoria.');
        }
        if (!preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(:00)?$/', $hora_inicio, $partes)) {
            throw new ValidacionException('La hora no tiene un formato válido (HH:MM).');
        }

        $this->hora_inicio = sprintf('%02d:%s', $partes[1], $partes[2]);
    }

    public function setMotivo_consulta($motivo_consulta) {
        $limpio = preg_replace('/\s+/u', ' ', trim((string)$motivo_consulta));

        if ($limpio === null) {
            throw new ValidacionException('El motivo de consulta contiene caracteres no válidos.');
        }
        if ($limpio === '') {
            throw new ValidacionException('El motivo de consulta es obligatorio.');
        }
        if (mb_strlen($limpio) > 255) {
            throw new ValidacionException('El motivo de consulta no puede superar los 255 caracteres.');
        }

        $this->motivo_consulta = $limpio;
    }

    //Solo se guardan los id del paciente, el profesional y la especialidad
    public function setId_paciente($id_paciente) {
        if (!is_numeric($id_paciente) || $id_paciente <= 0) {
            throw new ValidacionException('El paciente del turno no es válido.');
        }
        $this->id_paciente = $id_paciente;
    }

    public function setId_profesional($id_profesional) {
        if (!is_numeric($id_profesional) || $id_profesional <= 0) {
            throw new ValidacionException('El profesional del turno no es válido.');
        }
        $this->id_profesional = $id_profesional;
    }

    public function setId_especialidad($id_especialidad) {
        if (!is_numeric($id_especialidad) || $id_especialidad <= 0) {
            throw new ValidacionException('La especialidad del turno no es válida.');
        }
        $this->id_especialidad = $id_especialidad;
    }

    //El estado NO tiene setter: se cambia con cambiarEstado() (o confirmar(), cancelar()...) que controla las transiciones

    //ESTADO DEL TURNO
    //Un turno "activo" es el que todavia puede cancelarse o reprogramarse
    public function estaActivo() {
        return $this->id_estado_turno === EstadoTurno::PENDIENTE || $this->id_estado_turno === EstadoTurno::CONFIRMADO;
    }

    public function getNombreEstado() {
        return EstadoTurno::getNombre($this->id_estado_turno);
    }

    //Cambios de estado permitidos (RF 004-05): Realizado, Cancelado y Ausente son finales
    public function cambiarEstado($nuevo_estado) {
        if (!EstadoTurno::esValido($nuevo_estado)) {
            throw new ValidacionException('El estado indicado no es válido.');
        }

        $permitidos = array(
            EstadoTurno::PENDIENTE => array(EstadoTurno::CONFIRMADO, EstadoTurno::CANCELADO),
            EstadoTurno::CONFIRMADO => array(EstadoTurno::REALIZADO, EstadoTurno::CANCELADO, EstadoTurno::AUSENTE),
            EstadoTurno::REALIZADO => array(),
            EstadoTurno::CANCELADO => array(),
            EstadoTurno::AUSENTE => array()
        );

        if (!in_array((int)$nuevo_estado, $permitidos[$this->id_estado_turno], true)) {
            throw new ValidacionException('No se puede pasar un turno de "' . $this->getNombreEstado() . '" a "' . EstadoTurno::getNombre($nuevo_estado) . '".');
        }

        $this->id_estado_turno = (int)$nuevo_estado;
    }

    public function confirmar() {
        $this->cambiarEstado(EstadoTurno::CONFIRMADO);
    }

    public function cancelar() {
        $this->cambiarEstado(EstadoTurno::CANCELADO);
    }

    public function marcarRealizado() {
        $this->cambiarEstado(EstadoTurno::REALIZADO);
    }

    public function marcarAusente() {
        $this->cambiarEstado(EstadoTurno::AUSENTE);
    }

    //Cambia fecha y hora (RF 004-04). Solo si el turno sigue activo.
    //Que el nuevo horario este libre y dentro de la disponibilidad lo controla el servicio.
    public function reprogramar($nueva_fecha, $nueva_hora) {
        if (!$this->estaActivo()) {
            throw new ValidacionException('No se puede reprogramar un turno ' . strtolower($this->getNombreEstado()) . '.');
        }

        $this->setFecha($nueva_fecha);
        $this->setHora_inicio($nueva_hora);
    }

    //METODOS DE CONSULTA (los usa el servicio para hacer cumplir las reglas)
    //Dice si el turno es de una fecha y hora posteriores a este momento
    public function esFuturo() {
        return strtotime($this->fecha . ' ' . $this->hora_inicio) > time();
    }

    public function perteneceAPaciente($id_paciente) {
        return $this->id_paciente == $id_paciente;
    }

    public function perteneceAProfesional($id_profesional) {
        return $this->id_profesional == $id_profesional;
    }

}