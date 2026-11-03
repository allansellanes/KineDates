<?php

namespace KineDates\Logica\Modelos;

class Paciente extends Usuario {
public function getRol() {
    return Rol::PACIENTE;
}
public function getPermisos() {
    return array(
        Permiso::CONSULTAR_PROFESIONALES,
        Permiso::CONSULTAR_ESPECIALIDADES,
        Permiso::CONSULTAR_DISPONIBILIDAD,
        Permiso::RESERVAR_TURNO,
        Permiso::CONSULTAR_TURNOS,
        Permiso::CANCELAR_TURNO,
        Permiso::REPROGRAMAR_TURNO,
        Permiso::CONSULTAR_HISTORIAL
    );
}
}
?>