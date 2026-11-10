<?php

//El namespace tiene que coincidir con la carpeta: logica/interfaces/
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Disponibilidad;
use KineDates\Logica\Modelos\Usuario;

/*Contrato de la gestion de la disponibilidad horaria (modulo 3: RF 003-01 y 003-02).
$actor es el usuario que realiza la operacion: el servicio comprueba con tienePermiso() que pueda hacerla.
Los datos invalidos o la falta de permisos lanzan ValidacionException.*/
interface IDisponibilidadServicio {

    /*Solo un profesional activo (GESTIONAR_DISPONIBILIDAD); se registra a su nombre.
    Controla que no se superponga con otras suyas (seSuperponeCon).*/
    public function registrarDisponibilidad(Usuario $actor, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): Disponibilidad;

    //Un profesional solo puede modificar las suyas
    public function modificarDisponibilidad(Usuario $actor, int $id_disponibilidad, int $dia_semana, string $hora_inicio, string $hora_fin, int $duracion_turno): void;

    //Un profesional solo puede eliminar las suyas
    public function eliminarDisponibilidad(Usuario $actor, int $id_disponibilidad): void;

    //Devuelve las disponibilidades de un profesional. Las ve el propio profesional o un paciente que reserva.
    public function listarDisponibilidades(Usuario $actor, int $id_profesional): array;

}