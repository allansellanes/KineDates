<?php

namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Disponibilidad {

    private $id_disponibilidad;
    private $dia_semana;
    private $hora_inicio;
    private $hora_fin;
    private $duracion_turno;
    private $id_profesional;

    //CONSTRUCTOR
    public function __construct($id_disponibilidad, $dia_semana, $hora_inicio, $hora_fin, $duracion_turno, $id_profesional) {
        $this->id_disponibilidad = $id_disponibilidad;

        //Se usan los setters para que las validaciones corran siempre
        $this->setDia_semana($dia_semana);
        $this->setHorario($hora_inicio, $hora_fin, $duracion_turno);
        $this->setId_profesional($id_profesional);
    }

    //GETTERS
    public function getId_disponibilidad() {
        return $this->id_disponibilidad;
    }

    public function getDia_semana() {
        return $this->dia_semana;
    }

    public function getHora_inicio() {
        return $this->hora_inicio;
    }

    public function getHora_fin() {
        return $this->hora_fin;
    }

    public function getDuracion_turno() {
        return $this->duracion_turno;
    }

    public function getId_profesional() {
        return $this->id_profesional;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_disponibilidad($id_disponibilidad) {
        if ($this->id_disponibilidad !== null) {
            throw new ValidacionException('La disponibilidad ya tiene un id asignado.');
        }
        if ($id_disponibilidad <= 0) {
            throw new ValidacionException('El id de disponibilidad no es válido.');
        }
        $this->id_disponibilidad = $id_disponibilidad;
    }

    //1 = lunes, 2 = martes ... 7 = domingo
    public function setDia_semana($dia_semana) {
        if (!is_numeric($dia_semana) || $dia_semana < 1 || $dia_semana > 7 || (int)$dia_semana != $dia_semana) {
            throw new ValidacionException('El día de la semana debe ser un número del 1 (lunes) al 7 (domingo).');
        }
        $this->dia_semana = (int)$dia_semana;
    }

    //Las horas y la duracion dependen unas de otras, por eso se validan juntas en un solo metodo
    //(tambien se usa para modificar la disponibilidad, RF 003-02)
    public function setHorario($hora_inicio, $hora_fin, $duracion_turno) {
        $inicio = $this->validarHora($hora_inicio, 'inicio');
        $fin = $this->validarHora($hora_fin, 'fin');

        if ($this->aMinutos($inicio) >= $this->aMinutos($fin)) {
            throw new ValidacionException('La hora de inicio debe ser anterior a la hora de finalización.');
        }

        if (!is_numeric($duracion_turno) || (int)$duracion_turno != $duracion_turno) {
            throw new ValidacionException('La duración del turno debe ser un número entero de minutos.');
        }
        $duracion = (int)$duracion_turno;

        if ($duracion < 5 || $duracion > 240) {
            throw new ValidacionException('La duración del turno debe estar entre 5 y 240 minutos.');
        }
        if ($duracion > $this->aMinutos($fin) - $this->aMinutos($inicio)) {
            throw new ValidacionException('La duración del turno no puede ser mayor que el horario de atención.');
        }

        $this->hora_inicio = $inicio;
        $this->hora_fin = $fin;
        $this->duracion_turno = $duracion;
    }

    //Es el profesional dueño de la disponibilidad (solo se guarda el id)
    public function setId_profesional($id_profesional) {
        if (!is_numeric($id_profesional) || $id_profesional <= 0) {
            throw new ValidacionException('El profesional de la disponibilidad no es válido.');
        }
        $this->id_profesional = $id_profesional;
    }

    //METODOS PROPIOS DE LA DISPONIBILIDAD
    public function getNombreDia() {
        $dias = array(1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo');
        return $dias[$this->dia_semana];
    }

    //Dice si dos disponibilidades se pisan (mismo profesional, mismo dia y horas cruzadas).
    //Solo informa; quien la compara contra todas las del profesional y rechaza es el servicio.
    public function seSuperponeCon($otra) {
        if ($this->id_profesional != $otra->getId_profesional()) {
            return false;
        }
        if ($this->dia_semana != $otra->getDia_semana()) {
            return false;
        }
        return $this->aMinutos($this->hora_inicio) < $this->aMinutos($otra->getHora_fin())
            && $this->aMinutos($otra->getHora_inicio()) < $this->aMinutos($this->hora_fin);
    }

    //Devuelve las horas de inicio de cada turno que entra completo en la franja
    //Ej: 09:00 a 11:00 con turnos de 30 min => 09:00, 09:30, 10:00, 10:30
    public function generarHorarios() {
        $horarios = array();
        $minuto = $this->aMinutos($this->hora_inicio);
        $fin = $this->aMinutos($this->hora_fin);

        while ($minuto + $this->duracion_turno <= $fin) {
            $horarios[] = sprintf('%02d:%02d', intdiv($minuto, 60), $minuto % 60);
            $minuto += $this->duracion_turno;
        }

        return $horarios;
    }

    //AUXILIARES PRIVADOS
    //Acepta "9:00", "09:00" o "09:00:00" (asi viene un TIME de la base) y lo deja como "09:00"
    private function validarHora($hora, $campo) {
        $hora = trim($hora);

        if ($hora === '') {
            throw new ValidacionException("La hora de $campo es obligatoria.");
        }
        if (!preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(:00)?$/', $hora, $partes)) {
            throw new ValidacionException("La hora de $campo no tiene un formato válido (HH:MM).");
        }

        return sprintf('%02d:%s', $partes[1], $partes[2]);
    }

    //Pasa "09:30" a minutos desde las 00:00 (570), para poder comparar y sumar
    private function aMinutos($hora) {
        $partes = explode(':', $hora);
        return $partes[0] * 60 + $partes[1];
    }

}