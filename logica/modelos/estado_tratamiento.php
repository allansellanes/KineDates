<?php

//El namespace tiene que coincidir con la carpeta donde esta el archivo
namespace KineDates\Logica\Modelos;

//Estados de un tratamiento. Los numeros tienen que ser LOS MISMOS que los id de la tabla estado_tratamiento
//(en datos.sql: 1 En curso, 2 Suspendido, 3 Finalizado)
class EstadoTratamiento {
    const EN_CURSO = 1;
    const SUSPENDIDO = 2;
    const FINALIZADO = 3;

    //Devuelve el nombre para mostrar en pantalla
    public static function getNombre($id_estado) {
        $nombres = array(
            self::EN_CURSO => 'En curso',
            self::SUSPENDIDO => 'Suspendido',
            self::FINALIZADO => 'Finalizado'
        );

        return isset($nombres[$id_estado]) ? $nombres[$id_estado] : null;
    }

    //Dice si el numero es uno de los estados que existen
    public static function esValido($id_estado) {
        return self::getNombre($id_estado) !== null;
    }
}