<?php

//El namespace tiene que coincidir con la carpeta: persistencia/interfaces/
namespace KineDates\Persistencia\Interfaces;

use KineDates\Logica\Modelos\HistorialTurno;
use KineDates\Logica\Modelos\Turno;

//Contrato del acceso a datos de los turnos (tablas turno e historial_turno).
//El historial pertenece al turno, por eso lo maneja el mismo repositorio.
//Todos los metodos pueden lanzar PersistenciaException si falla la base de datos.
interface ITurnoRepositorio {

    //Inserta el turno y le asigna el id generado
    public function guardar(Turno $turno): void;

    public function buscarPorId(int $id_turno): ?Turno;

    //Guarda el estado, la fecha y la hora del turno
    public function actualizar(Turno $turno): void;

    //Inserta un registro de auditoria y le asigna el id generado
    public function guardarHistorial(HistorialTurno $registro): void;

    //Dice si el profesional ya tiene un turno activo (pendiente o confirmado) en esa fecha y hora.
    //$excluir_id sirve para reprogramar: el turno que se esta moviendo no cuenta.
    public function existeTurnoActivo(int $id_profesional, string $fecha, string $hora, ?int $excluir_id = null): bool;

    //Turnos activos (pendientes o confirmados) de un profesional desde hoy en adelante.
    //Los usa la disponibilidad para no dejar turnos sin horario de atencion.
    public function listarActivosFuturos(int $id_profesional): array;

    //Horas ("HH:MM") ocupadas por turnos activos del profesional en una fecha
    public function horasOcupadas(int $id_profesional, string $fecha): array;

    //Turnos con los nombres ya resueltos. Cada elemento: array('turno' => Turno, 'paciente' => texto, 'profesional' => texto, 'especialidad' => texto).
    //Filtros opcionales por paciente y/o profesional (null = todos). Orden: fecha y hora.
    public function listarDetalle(?int $id_paciente, ?int $id_profesional): array;

    //Historial con los datos del turno. Cada elemento: array('registro' => HistorialTurno, 'paciente', 'profesional', 'usuario', 'fecha_turno', 'hora_turno').
    //Mismos filtros. Orden: lo mas reciente primero.
    public function listarHistorial(?int $id_paciente, ?int $id_profesional): array;

    //Ejecuta $operacion dentro de una transaccion: si algo falla se deshace todo (el turno y su historial van juntos)
    public function ejecutarEnTransaccion(callable $operacion);

}