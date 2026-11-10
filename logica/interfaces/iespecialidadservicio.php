<?php

//El namespace tiene que coincidir con la carpeta: logica/interfaces/
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Especialidad;
use KineDates\Logica\Modelos\Usuario;

/*Contrato de la gestion de especialidades (modulo 2: RF 002-02 y 002-05).
$actor es el usuario que realiza la operacion: el servicio comprueba con tienePermiso() que pueda hacerla.
Los datos invalidos o la falta de permisos lanzan ValidacionException.*/
interface IEspecialidadServicio {

    //Solo el administrador (GESTIONAR_ESPECIALIDADES). Controla que el nombre no este repetido.
    public function registrarEspecialidad(Usuario $actor, string $nombre, ?string $descripcion): Especialidad;

    public function modificarEspecialidad(Usuario $actor, int $id_especialidad, string $nombre, ?string $descripcion): void;

    public function activarEspecialidad(Usuario $actor, int $id_especialidad): void;

    public function desactivarEspecialidad(Usuario $actor, int $id_especialidad): void;

    //El paciente ve solo las activas (CONSULTAR_ESPECIALIDADES); el administrador ve todas
    public function listarEspecialidades(Usuario $actor): array;

    public function buscarEspecialidad(Usuario $actor, int $id_especialidad): ?Especialidad;

}