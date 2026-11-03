<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Profesional extends Usuario {

    private $matricula;
    private $descripcion;
    private $especialidades;

    //CONSTRUCTOR
    //Los primeros datos son los de Usuario, se los pasamos al constructor del padre
    public function __construct($id_usuario, $nombre, $apellido, $correo, $contrasena, $matricula, $descripcion = null, $activo = true, $telefonos = array(), $especialidades = array()) {
        parent::__construct($id_usuario, $nombre, $apellido, $correo, $contrasena, $activo, $telefonos);

        $this->especialidades = array();

        //Se usan los setters para que las validaciones corran siempre
        $this->setMatricula($matricula);
        $this->setDescripcion($descripcion);

        foreach ($especialidades as $especialidad) {
            $this->agregarEspecialidad($especialidad);
        }
    }

    //METODOS ABSTRACTOS DE USUARIO
    public function getRol() {
        return Rol::PROFESIONAL;
    }

    public function getPermisos() {
        return array(
            Permiso::GESTIONAR_DISPONIBILIDAD,
            Permiso::CONSULTAR_AGENDA,
            Permiso::CANCELAR_TURNO,
            Permiso::REPROGRAMAR_TURNO,
            Permiso::ACTUALIZAR_ESTADO_TURNO,
            Permiso::REGISTRAR_TRATAMIENTO,
            Permiso::REGISTRAR_SESION,
            Permiso::CONSULTAR_HISTORIAL
        );
    }

    //GETTERS
    public function getMatricula() {
        return $this->matricula;
    }

    public function getDescripcion() {
        return $this->descripcion;
    }

    public function getEspecialidades() {
        return $this->especialidades;
    }

    //SETTERS
    //Que la matricula no este repetida lo controla el servicio, igual que con el correo
    public function setMatricula($matricula) {
        //Se guarda en mayuscula para que "ab123" y "AB123" sean la misma matricula
        $matricula = mb_strtoupper(trim($matricula));

        if ($matricula === '') {
            throw new ValidacionException('La matrícula es obligatoria.');
        }
        if (mb_strlen($matricula) > 20) {
            throw new ValidacionException('La matrícula no puede superar los 20 caracteres.');
        }
        if (!preg_match('/^[A-Z0-9\/-]+$/', $matricula)) {
            throw new ValidacionException('La matrícula solo puede tener letras, números, guiones y barras.');
        }

        $this->matricula = $matricula;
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

    //ESPECIALIDADES
    //Se compara por nombre (en minuscula) porque el id puede ser null si todavia no se guardo
    public function agregarEspecialidad($especialidad) {
        foreach ($this->especialidades as $existente) {
            if (mb_strtolower($existente->getNombre()) === mb_strtolower($especialidad->getNombre())) {
                throw new ValidacionException('El profesional ya tiene asignada esa especialidad.');
            }
        }
        $this->especialidades[] = $especialidad;
    }

    public function quitarEspecialidad($nombre) {
        $encontrada = false;
        $restantes = array();

        foreach ($this->especialidades as $especialidad) {
            if (mb_strtolower($especialidad->getNombre()) === mb_strtolower($nombre)) {
                $encontrada = true;
            } else {
                $restantes[] = $especialidad;
            }
        }

        if (!$encontrada) {
            throw new ValidacionException('El profesional no tiene esa especialidad.');
        }

        $this->especialidades = $restantes;
    }

}