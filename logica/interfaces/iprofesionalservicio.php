<?php

//El namespace tiene que coincidir con la carpeta: logica/interfaces/
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Usuario;

/*Contrato de la gestion de profesionales (modulo 2: RF 002-01, 002-03 y 002-04).
$actor es el usuario que realiza la operacion: el servicio comprueba con tienePermiso() que pueda hacerla.
Los datos invalidos o la falta de permisos lanzan ValidacionException.*/
interface IProfesionalServicio {

    //Solo el administrador (GESTIONAR_PROFESIONALES). Controla correo y matricula unicos
    //y que las especialidades existan. $ids_especialidades es un array de id.
    public function registrarProfesional(Usuario $actor, string $nombre, string $apellido, string $correo, string $contrasena, string $telefono, string $matricula, ?string $descripcion, array $ids_especialidades): Profesional;

    //Solo el administrador. Los datos personales se cambian con IUsuarioServicio::modificarDatos().
    public function modificarProfesional(Usuario $actor, int $id_profesional, string $matricula, ?string $descripcion, array $ids_especialidades): void;

    //Con permiso CONSULTAR_PROFESIONALES (paciente) o GESTIONAR_PROFESIONALES (administrador).
    //Si se pasa $id_especialidad se filtra por ella.
    public function listarProfesionales(Usuario $actor, ?int $id_especialidad = null): array;

    public function buscarProfesional(Usuario $actor, int $id_profesional): ?Profesional;

}