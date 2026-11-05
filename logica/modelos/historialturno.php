<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

use DateTime;
use KineDates\Logica\Excepciones\ValidacionException;

//Es un registro de auditoria: una vez creado NO se modifica, por eso no tiene setters
//(solo el id, que se asigna una vez despues de insertar)
class HistorialTurno {

    private $id_registro;
    private $accion;
    private $fecha_registro;
    private $fecha_anterior;
    private $hora_anterior;
    private $id_turno;
    private $id_usuario;
    private $id_estado_anterior;
    private $id_estado_nuevo;

    //CONSTRUCTOR
    //fecha_registro: si viene null se usa la fecha y hora actuales (la pone el sistema, no el usuario)
    //fecha_anterior y hora_anterior: solo para REPROGRAMACION (null en las demas acciones)
    //id_estado_anterior: solo para CAMBIO_ESTADO y CANCELACION (null en las demas acciones)
    public function __construct($id_registro, $accion, $fecha_registro, $fecha_anterior, $hora_anterior, $id_turno, $id_usuario, $id_estado_anterior, $id_estado_nuevo) {
        $this->id_registro = $id_registro;

        if (!AccionHistorial::esValida($accion)) {
            throw new ValidacionException('La acción del historial no es válida.');
        }
        $this->accion = $accion;

        $this->fecha_registro = $this->validarFechaRegistro($fecha_registro);

        //La fecha y la hora anteriores van juntas y solo si se reprogramo
        if ($accion === AccionHistorial::REPROGRAMACION) {
            $this->fecha_anterior = $this->validarFecha($fecha_anterior);
            $this->hora_anterior = $this->validarHora($hora_anterior);
        } else {
            if ($fecha_anterior !== null || $hora_anterior !== null) {
                throw new ValidacionException('Solo una reprogramación puede tener fecha y hora anteriores.');
            }
            $this->fecha_anterior = null;
            $this->hora_anterior = null;
        }

        $this->id_turno = $this->validarId($id_turno, 'turno');
        $this->id_usuario = $this->validarId($id_usuario, 'usuario');

        //El estado nuevo siempre existe: es el estado en el que quedo el turno
        if (!EstadoTurno::esValido($id_estado_nuevo)) {
            throw new ValidacionException('El estado nuevo del turno no es válido.');
        }
        $this->id_estado_nuevo = (int)$id_estado_nuevo;

        //El estado anterior solo existe si hubo un cambio de estado
        if ($accion === AccionHistorial::CAMBIO_ESTADO || $accion === AccionHistorial::CANCELACION) {
            if (!EstadoTurno::esValido($id_estado_anterior)) {
                throw new ValidacionException('El estado anterior del turno no es válido.');
            }
            $this->id_estado_anterior = (int)$id_estado_anterior;
        } else {
            if ($id_estado_anterior !== null) {
                throw new ValidacionException('Esta acción no puede tener un estado anterior.');
            }
            $this->id_estado_anterior = null;
        }
    }

    //GETTERS
    public function getId_registro() {
        return $this->id_registro;
    }

    public function getAccion() {
        return $this->accion;
    }

    public function getFecha_registro() {
        return $this->fecha_registro;
    }

    public function getFecha_anterior() {
        return $this->fecha_anterior;
    }

    public function getHora_anterior() {
        return $this->hora_anterior;
    }

    public function getId_turno() {
        return $this->id_turno;
    }

    public function getId_usuario() {
        return $this->id_usuario;
    }

    public function getId_estado_anterior() {
        return $this->id_estado_anterior;
    }

    public function getId_estado_nuevo() {
        return $this->id_estado_nuevo;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_registro($id_registro) {
        if ($this->id_registro !== null) {
            throw new ValidacionException('El registro ya tiene un id asignado.');
        }
        if ($id_registro <= 0) {
            throw new ValidacionException('El id de registro no es válido.');
        }
        $this->id_registro = $id_registro;
    }

    //AUXILIARES PRIVADOS
    private function validarId($id, $campo) {
        if (!is_numeric($id) || $id <= 0) {
            throw new ValidacionException("El $campo del registro no es válido.");
        }
        return $id;
    }

    //Formato AAAA-MM-DD HH:MM:SS (asi viene un DATETIME de la base)
    private function validarFechaRegistro($fecha_registro) {
        if ($fecha_registro === null) {
            return date('Y-m-d H:i:s');
        }

        $fecha_registro = trim($fecha_registro);
        $fecha = DateTime::createFromFormat('Y-m-d H:i:s', $fecha_registro);

        if ($fecha === false || $fecha->format('Y-m-d H:i:s') !== $fecha_registro) {
            throw new ValidacionException('La fecha de registro no es válida (formato AAAA-MM-DD HH:MM:SS).');
        }

        return $fecha_registro;
    }

    private function validarFecha($fecha) {
        $fecha = trim((string)$fecha);

        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $fecha, $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
            throw new ValidacionException('La fecha anterior no es válida (formato AAAA-MM-DD).');
        }

        return $fecha;
    }

    //Acepta "9:00", "09:00" o "09:00:00" y lo deja como "09:00"
    private function validarHora($hora) {
        $hora = trim((string)$hora);

        if (!preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(:00)?$/', $hora, $partes)) {
            throw new ValidacionException('La hora anterior no tiene un formato válido (HH:MM).');
        }

        return sprintf('%02d:%s', $partes[1], $partes[2]);
    }

}