<?php
namespace KineDates\Logica\Modelos;
class Administrador extends Usuario {
public function getRol() {
    return ROL::ADMINISTRADOR;
}
public function getPermisos() {
    return array (
        Permiso::CONSULTAR_USUARIOS,
        Permiso::GESTIONAR_USUARIOS,
        Permiso::CONSULTAR_PROFESIONALES,
        Permiso::CONSULTAR_ESPECIALIDADES,
        Permiso::GESTIONAR_PROFESIONALES,
        Permiso::GESTIONAR_ESPECIALIDADES,
        Permiso::CONSULTAR_TURNOS,
        Permiso::CONSULTAR_HISTORIAL,
    );
}
}



?>