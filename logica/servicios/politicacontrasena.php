<?php
namespace KineDates\Logica\Servicios;

use KineDates\Logica\Excepciones\ValidacionException;

//Regla de la contraseña centralizada en un archivo, para que la usen el registro, el alta de profesionales y el cambio de contraseña.
class PoliticaContrasena {

    const LARGO_MINIMO = 8;
    const LARGO_MAXIMO = 72; //limite de password_hash (bcrypt)

    public static function validar(string $contrasena): void {
        if ($contrasena === '') {
            throw new ValidacionException('La contraseña es obligatoria.');
        }
        if (strlen($contrasena) < self::LARGO_MINIMO) {
            throw new ValidacionException('La contraseña debe tener al menos ' . self::LARGO_MINIMO . ' caracteres.');
        }
        if (strlen($contrasena) > self::LARGO_MAXIMO) {
            throw new ValidacionException('La contraseña no puede superar los ' . self::LARGO_MAXIMO . ' caracteres.');
        }
    }

}