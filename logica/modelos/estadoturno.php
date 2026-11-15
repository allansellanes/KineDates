<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

//Estados de un turno. Los numeros tienen que ser LOS MISMOS que los id de la tabla estado_turno
//(en datos.sql: 1 Pendiente, 2 Confirmado, 3 Realizado, 4 Cancelado, 5 Ausente)
class EstadoTurno {
    const PENDIENTE = 1;
    const CONFIRMADO = 2;
    const REALIZADO = 3;
    const CANCELADO = 4;
    const AUSENTE = 5;

    //Devuelve el nombre para mostrar en pantalla
    public static function getNombre($id_estado) {
        $nombres = array(
            self::PENDIENTE => 'Pendiente',
            self::CONFIRMADO => 'Confirmado',
            self::REALIZADO => 'Realizado',
            self::CANCELADO => 'Cancelado',
            self::AUSENTE => 'Ausente'
        );

        return isset($nombres[$id_estado]) ? $nombres[$id_estado] : null;
    }

    //Dice si el numero es uno de los estados que existen
    public static function esValido($id_estado) {
        return self::getNombre($id_estado) !== null;
    }
}