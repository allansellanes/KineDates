<?php
namespace KineDates\Logica\Interfaces;

use KineDates\Logica\Modelos\Usuario;

/*Contrato de la gestion de usuarios (modulo 1: RF 001-04 y 001-05).
$actor es el usuario que realiza la operacion: el servicio comprueba con tienePermiso() que pueda hacerla.
Los datos invalidos o la falta de permisos lanzan ValidacionException.*/
interface IUsuarioServicio {

    //Solo con permiso GESTIONAR_USUARIOS (administrador)
    public function listarUsuarios(Usuario $actor): array;

    //Devuelve null si no existe. Un usuario puede ver su propia cuenta; ver otras requiere permiso.
    public function buscarUsuario(Usuario $actor, int $id_usuario): ?Usuario;

    /*Cada usuario modifica sus propios datos; el administrador puede modificar los de cualquiera.
    Controla que el nuevo correo no pertenezca a otro usuario.*/
    public function modificarDatos(Usuario $actor, int $id_usuario, string $nombre, string $apellido, string $correo): void;

    //Controla la contraseña actual, el largo de la nueva y la guarda hasheada
    public function cambiarContrasena(Usuario $actor, string $contrasena_actual, string $contrasena_nueva): void;

    public function agregarTelefono(Usuario $actor, int $id_usuario, string $numero): void;

    public function quitarTelefono(Usuario $actor, int $id_usuario, string $numero): void;

    //Solo el administrador
    public function activarUsuario(Usuario $actor, int $id_usuario): void;

    //Solo el administrador. Un administrador no puede desactivar su propia cuenta (RF 001-05).
    public function desactivarUsuario(Usuario $actor, int $id_usuario): void;

}