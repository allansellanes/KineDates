<?php

//El namespace sigue la carpeta: logica/excepciones/
namespace KineDates\Logica\Excepciones;

use Exception;

//Se lanza cuando un dato que ingresó el usuario no es válido
//(nombre vacío, correo con mal formato, etc.). El mensaje se le puede mostrar al usuario.
class ValidacionException extends Exception {
}