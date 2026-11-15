<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

//Acciones que se registran en el historial de un turno (columna accion de historial_turno)
class AccionHistorial {
    const CREACION = 'creacion';
    const CAMBIO_ESTADO = 'cambio_estado';
    const CANCELACION = 'cancelacion';
    const REPROGRAMACION = 'reprogramacion';

    //Dice si el texto es una de las acciones que existen
    public static function esValida($accion) {
        return $accion === self::CREACION
            || $accion === self::CAMBIO_ESTADO
            || $accion === self::CANCELACION
            || $accion === self::REPROGRAMACION;
    }
}