<?php

//El namespace tiene que coincidir con la carpeta: logica/interfaces/
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Turno;
use KineDates\Logica\Modelos\Usuario;

//Contrato de las reglas de negocio de los turnos (modulo 4) y de su historial.
//Lanzan ValidacionException si no se cumple una regla (mensaje para mostrar al usuario).
interface ITurnoServicio {

    //El paciente reserva un turno (nace Pendiente). Controla que el horario exista en la disponibilidad, este libre y sea futuro.
    public function reservarTurno(Usuario $actor, int $id_profesional, int $id_especialidad, string $fecha, string $hora, string $motivo): Turno;

    //Horas libres ("HH:MM") de un profesional en una fecha
    public function horariosLibres(Usuario $actor, int $id_profesional, string $fecha): array;

    //Lo mismo, para quien reprograma un turno (paciente o profesional)
    public function horariosLibresParaReprogramar(Usuario $actor, int $id_profesional, string $fecha): array;

    //Paciente: sus turnos. Profesional: su agenda. Administrador: todos.
    //Cada elemento: array('turno', 'paciente', 'profesional', 'especialidad')
    public function listarTurnos(Usuario $actor): array;

    //Historial de los turnos que el usuario puede ver (mismos alcances que listarTurnos)
    public function listarHistorial(Usuario $actor): array;

    public function buscarTurno(Usuario $actor, int $id_turno): ?Turno;

    //Paciente o profesional (del turno) cancelan un turno activo
    public function cancelarTurno(Usuario $actor, int $id_turno): void;

    //Cambio de fecha y hora de un turno activo (paciente o profesional del turno)
    public function reprogramarTurno(Usuario $actor, int $id_turno, string $nueva_fecha, string $nueva_hora): void;

    //Solo el profesional del turno
    public function confirmarTurno(Usuario $actor, int $id_turno): void;

    public function marcarRealizado(Usuario $actor, int $id_turno): void;

    public function marcarAusente(Usuario $actor, int $id_turno): void;

}