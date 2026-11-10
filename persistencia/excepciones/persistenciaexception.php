<?php
namespace KineDates\Persistencia\Excepciones;

use Exception;

//Se lanza cuando falla algo al hablar con la base de datos (PDOException).
//El repositorio guarda el detalle tecnico en el log y lanza esta excepcion con un mensaje generico.
class PersistenciaException extends Exception {
}