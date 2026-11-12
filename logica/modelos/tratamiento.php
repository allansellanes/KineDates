<?php

namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Tratamiento {

    private $id_tratamiento;
    private $nombre;
    private $descripcion;
    private $fecha_inicio;
    private $fecha_estimada_fin;
    private $id_paciente;
    private $id_profesional;
    private $id_estado_tratamiento;

    //CONSTRUCTOR
    //Un tratamiento nuevo arranca En curso. Al cargarlo de la base se pasa el estado que tenia.
    public function __construct($id_tratamiento, $nombre, $descripcion, $fecha_inicio, $fecha_estimada_fin, $id_paciente, $id_profesional, $id_estado_tratamiento = EstadoTratamiento::EN_CURSO) {
        $this->id_tratamiento = $id_tratamiento;

        //Se usan los setters para que las validaciones corran siempre
        $this->setNombre($nombre);
        $this->setDescripcion($descripcion);
        $this->setFechas($fecha_inicio, $fecha_estimada_fin);
        $this->setId_paciente($id_paciente);
        $this->setId_profesional($id_profesional);

        if (!EstadoTratamiento::esValido($id_estado_tratamiento)) {
            throw new ValidacionException('El estado del tratamiento no es válido.');
        }
        $this->id_estado_tratamiento = (int)$id_estado_tratamiento;
    }

    //GETTERS
    public function getId_tratamiento() {
        return $this->id_tratamiento;
    }

    public function getNombre() {
        return $this->nombre;
    }

    public function getDescripcion() {
        return $this->descripcion;
    }

    public function getFecha_inicio() {
        return $this->fecha_inicio;
    }

    public function getFecha_estimada_fin() {
        return $this->fecha_estimada_fin;
    }

    public function getId_paciente() {
        return $this->id_paciente;
    }

    public function getId_profesional() {
        return $this->id_profesional;
    }

    public function getId_estado_tratamiento() {
        return $this->id_estado_tratamiento;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_tratamiento($id_tratamiento) {
        if ($this->id_tratamiento !== null) {
            throw new ValidacionException('El tratamiento ya tiene un id asignado.');
        }
        if ($id_tratamiento <= 0) {
            throw new ValidacionException('El id de tratamiento no es válido.');
        }
        $this->id_tratamiento = $id_tratamiento;
    }

    public function setNombre($nombre) {
        $limpio = preg_replace('/\s+/u', ' ', trim((string)$nombre));

        if ($limpio === null) {
            throw new ValidacionException('El nombre contiene caracteres no válidos.');
        }
        if ($limpio === '') {
            throw new ValidacionException('El nombre del tratamiento es obligatorio.');
        }
        if (mb_strlen($limpio) > 100) {
            throw new ValidacionException('El nombre del tratamiento no puede superar los 100 caracteres.');
        }

        $this->nombre = $limpio;
    }

    //La descripcion es obligatoria (la columna descripcion de la tabla tratamiento es NOT NULL)
    public function setDescripcion($descripcion) {
        $descripcion = trim((string)$descripcion);

        if ($descripcion === '') {
            throw new ValidacionException('La descripción del tratamiento es obligatoria.');
        }
        if (mb_strlen($descripcion) > 500) {
            throw new ValidacionException('La descripción no puede superar los 500 caracteres.');
        }

        $this->descripcion = $descripcion;
    }

    //Las dos fechas dependen una de la otra, por eso se validan juntas en un solo metodo (RF 005-01)
    //La fecha estimada de fin es obligatoria y no puede ser anterior a la de inicio
    public function setFechas($fecha_inicio, $fecha_estimada_fin) {
        $inicio = $this->validarFecha($fecha_inicio, 'inicio');
        $fin = $this->validarFecha($fecha_estimada_fin, 'fin estimada');

        //Con el formato AAAA-MM-DD se pueden comparar como texto
        if ($fin < $inicio) {
            throw new ValidacionException('La fecha estimada de finalización no puede ser anterior a la fecha de inicio.');
        }

        $this->fecha_inicio = $inicio;
        $this->fecha_estimada_fin = $fin;
    }

    //Solo se guardan los id del paciente y el profesional
    public function setId_paciente($id_paciente) {
        if (!is_numeric($id_paciente) || $id_paciente <= 0) {
            throw new ValidacionException('El paciente del tratamiento no es válido.');
        }
        $this->id_paciente = $id_paciente;
    }

    public function setId_profesional($id_profesional) {
        if (!is_numeric($id_profesional) || $id_profesional <= 0) {
            throw new ValidacionException('El profesional del tratamiento no es válido.');
        }
        $this->id_profesional = $id_profesional;
    }

    //El estado NO tiene setter: se cambia con cambiarEstado() (o suspender(), reanudar()...) que controla las transiciones

    //ESTADO DEL TRATAMIENTO
    public function getNombreEstado() {
        return EstadoTratamiento::getNombre($this->id_estado_tratamiento);
    }

    public function estaEnCurso() {
        return $this->id_estado_tratamiento === EstadoTratamiento::EN_CURSO;
    }

    //Cambios permitidos: En curso <-> Suspendido, y desde cualquiera de los dos se puede Finalizar. Finalizado es final.
    public function cambiarEstado($nuevo_estado) {
        if (!EstadoTratamiento::esValido($nuevo_estado)) {
            throw new ValidacionException('El estado indicado no es válido.');
        }

        $permitidos = array(
            EstadoTratamiento::EN_CURSO => array(EstadoTratamiento::SUSPENDIDO, EstadoTratamiento::FINALIZADO),
            EstadoTratamiento::SUSPENDIDO => array(EstadoTratamiento::EN_CURSO, EstadoTratamiento::FINALIZADO),
            EstadoTratamiento::FINALIZADO => array()
        );

        if (!in_array((int)$nuevo_estado, $permitidos[$this->id_estado_tratamiento], true)) {
            throw new ValidacionException('No se puede pasar un tratamiento de "' . $this->getNombreEstado() . '" a "' . EstadoTratamiento::getNombre($nuevo_estado) . '".');
        }

        $this->id_estado_tratamiento = (int)$nuevo_estado;
    }

    public function suspender() {
        $this->cambiarEstado(EstadoTratamiento::SUSPENDIDO);
    }

    public function reanudar() {
        $this->cambiarEstado(EstadoTratamiento::EN_CURSO);
    }

    public function finalizar() {
        $this->cambiarEstado(EstadoTratamiento::FINALIZADO);
    }

    //METODOS DE CONSULTA (los usa el servicio para hacer cumplir las reglas)
    public function perteneceAPaciente($id_paciente) {
        return $this->id_paciente == $id_paciente;
    }

    public function perteneceAProfesional($id_profesional) {
        return $this->id_profesional == $id_profesional;
    }

    //AUXILIAR PRIVADO
    //Formato AAAA-MM-DD y tiene que ser una fecha que exista
    private function validarFecha($fecha, $campo) {
        $fecha = trim((string)$fecha);

        if ($fecha === '') {
            throw new ValidacionException("La fecha de $campo es obligatoria.");
        }
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $fecha, $partes) || !checkdate($partes[2], $partes[3], $partes[1])) {
            throw new ValidacionException("La fecha de $campo no es válida (formato AAAA-MM-DD).");
        }

        return $fecha;
    }

}