<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Sesion {

    private $id_sesion;
    private $fecha;
    private $observaciones;
    private $indicaciones;
    private $id_turno;
    private $id_tratamiento;

    //CONSTRUCTOR
    public function __construct($id_sesion, $fecha, $observaciones, $indicaciones, $id_turno, $id_tratamiento) {
        $this->id_sesion = $id_sesion;

        //Se usan los setters para que las validaciones corran siempre
        $this->setFecha($fecha);
        $this->setObservaciones($observaciones);
        $this->setIndicaciones($indicaciones);
        $this->setId_turno($id_turno);
        $this->setId_tratamiento($id_tratamiento);
    }

    //GETTERS
    public function getId_sesion() {
        return $this->id_sesion;
    }

    public function getFecha() {
        return $this->fecha;
    }

    public function getObservaciones() {
        return $this->observaciones;
    }

    public function getIndicaciones() {
        return $this->indicaciones;
    }

    public function getId_turno() {
        return $this->id_turno;
    }

    public function getId_tratamiento() {
        return $this->id_tratamiento;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_sesion($id_sesion) {
        if ($this->id_sesion !== null) {
            throw new ValidacionException('La sesión ya tiene un id asignado.');
        }
        if ($id_sesion <= 0) {
            throw new ValidacionException('El id de sesión no es válido.');
        }
        $this->id_sesion = $id_sesion;
    }

    //Formato AAAA-MM-DD y tiene que ser una fecha que exista
    public function setFecha($fecha) {
        $fecha = trim((string)$fecha);

        if ($fecha === '') {
            throw new ValidacionException('La fecha de la sesión es obligatoria.');
        }
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $fecha, $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
            throw new ValidacionException('La fecha de la sesión no es válida (formato AAAA-MM-DD).');
        }

        $this->fecha = $fecha;
    }

    //Las observaciones y las indicaciones son opcionales: si vienen vacias se guarda null
    public function setObservaciones($observaciones) {
        $this->observaciones = $this->validarTextoOpcional($observaciones, 'observaciones');
    }

    public function setIndicaciones($indicaciones) {
        $this->indicaciones = $this->validarTextoOpcional($indicaciones, 'indicaciones');
    }

    //Solo se guardan los id del turno y el tratamiento.
    //Que el turno este realizado, que sea del mismo paciente y profesional, y que no tenga ya otra
    //sesion lo controla el servicio (RF 005-02), porque necesita consultar otros datos.
    public function setId_turno($id_turno) {
        if (!is_numeric($id_turno) || $id_turno <= 0) {
            throw new ValidacionException('El turno de la sesión no es válido.');
        }
        $this->id_turno = $id_turno;
    }

    public function setId_tratamiento($id_tratamiento) {
        if (!is_numeric($id_tratamiento) || $id_tratamiento <= 0) {
            throw new ValidacionException('El tratamiento de la sesión no es válido.');
        }
        $this->id_tratamiento = $id_tratamiento;
    }

    //AUXILIAR PRIVADO
    private function validarTextoOpcional($texto, $campo) {
        if ($texto !== null) {
            $texto = trim($texto);
        }

        if ($texto === null || $texto === '') {
            return null;
        }
        if (mb_strlen($texto) > 1000) {
            throw new ValidacionException("Las $campo no pueden superar los 1000 caracteres.");
        }

        return $texto;
    }

}