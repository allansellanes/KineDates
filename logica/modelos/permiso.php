<?php

namespace KineDates\Logica\Modelos;

//ACCIONES QUE UN ROL PUEDE REALIZAR. SE USAN COMO Permiso::RESERVAR_TURNO, etc.

class Permiso { 
    //MÓDULO 1: USUARIOS
    const CONSULTAR_USUARIOS = 'consultar_usuarios';
    const GESTIONAR_USUARIOS = 'gestionar_usuarios';

    //MÓDULO 2: profesionales y especialidades
    const CONSULTAR_PROFESIONALES = 'consultar_profesionales';
    const CONSULTAR_ESPECIALIDADES = 'consultar_especialidades';
    const GESTIONAR_PROFESIONALES = 'gestionar_profesionales';
    const GESTIONAR_ESPECIALIDADES = 'gestionar_especialidades';

    //MODULO 3: agenda y disponibilidad
    const GESTIONAR_DISPONIBILIDAD = 'gestionar_disponibilidad';
    const CONSULTAR_AGENDA = 'consultar_agenda';

    const CONSULTAR_DISPONIBILIDAD = 'consultar_disponibilidad';
    //MODULO 4: turnos
    const RESERVAR_TURNO = 'reservar_turno';
    const CONSULTAR_TURNOS = 'consultar_turnos';
    const CANCELAR_TURNO = 'cancelar_turno';
    const REPROGRAMAR_TURNO = 'reprogramar_turno';
    const ACTUALIZAR_ESTADO_TURNO = 'actualizar_estado_turno';
 
    //MODULO 5: tratamientos e historial
    const REGISTRAR_TRATAMIENTO = 'registrar_tratamiento';
    const REGISTRAR_SESION = 'registrar_sesion';
    const CONSULTAR_HISTORIAL = 'consultar_historial';


}



?>