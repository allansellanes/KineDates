<?php

namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Especialidad {

    private $id_especialidad;
    private $nombre;
    private $descripcion;
    private $activa;
    private $id_administrador;

    //CONSTRUCTOR
    public function __construct($id_especialidad, $nombre, $descripcion, $id_administrador, $activa = true) {
        $this->id_especialidad = $id_especialidad;
        $this->activa = $activa;

        //Se usan los setters para que las validaciones corran siempre
        $this->setNombre($nombre);
        $this->setDescripcion($descripcion);
        $this->setId_administrador($id_administrador);
    }

    //GETTERS
    public function getId_especialidad() {
        return $this->id_especialidad;
    }

    public function getNombre() {
        return $this->nombre;
    }

    public function getDescripcion() {
        return $this->descripcion;
    }

    public function getActiva() {
        return $this->activa;
    }

    public function getId_administrador() {
        return $this->id_administrador;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_especialidad($id_especialidad) {
        if ($this->id_especialidad !== null) {
            throw new ValidacionException('La especialidad ya tiene un id asignado.');
        }
        if ($id_especialidad <= 0) {
            throw new ValidacionException('El id de especialidad no es válido.');
        }
        $this->id_especialidad = $id_especialidad;
    }

    //Que el nombre no este repetido lo controla el servicio, igual que con el correo
    public function setNombre($nombre) {
        $limpio = preg_replace('/\s+/u', ' ', trim($nombre));

        if ($limpio === null) {
            throw new ValidacionException('El nombre contiene caracteres no válidos.');
        }
        if ($limpio === '') {
            throw new ValidacionException('El nombre de la especialidad es obligatorio.');
        }
        if (mb_strlen($limpio) > 50) {
            throw new ValidacionException('El nombre de la especialidad no puede superar los 50 caracteres.');
        }
        if (!preg_match('/^\p{L}[\p{L}0-9 \'-]*$/u', $limpio)) {
            throw new ValidacionException('El nombre solo puede tener letras, números, espacios, apóstrofes y guiones.');
        }

        $this->nombre = $limpio;
    }

    //La descripcion es opcional: si viene vacia se guarda null
    public function setDescripcion($descripcion) {
        if ($descripcion !== null) {
            $descripcion = trim($descripcion);
        }

        if ($descripcion === null || $descripcion === '') {
            $this->descripcion = null;
            return;
        }
        if (mb_strlen($descripcion) > 500) {
            throw new ValidacionException('La descripción no puede superar los 500 caracteres.');
        }

        $this->descripcion = $descripcion;
    }

    //Es el administrador que registro la especialidad (solo se guarda el id)
    public function setId_administrador($id_administrador) {
        if (!is_numeric($id_administrador) || $id_administrador <= 0) {
            throw new ValidacionException('El administrador que registra la especialidad no es válido.');
        }
        $this->id_administrador = $id_administrador;
    }

    //La activa se cambia con activar() y desactivar(), no con un setter

    //METODOS PROPIOS DE LA ESPECIALIDAD
    public function estaActiva() {
        return $this->activa;
    }

    public function activar() {
        $this->activa = true;
    }

    public function desactivar() {
        $this->activa = false;
    }

}