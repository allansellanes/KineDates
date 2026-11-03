<?php

namespace KineDates\Logica\Modelos;

use KineDates\Logica\Excepciones\ValidacionException;

class Telefono {

    private $id_telefono;
    private $numero;

    //CONSTRUCTOR
    public function __construct($id_telefono, $numero) {
        $this->id_telefono = $id_telefono;
        $this->numero = $this->validarNumero($numero);
    }

    //GETTERS
    public function getId_telefono() {
        return $this->id_telefono;
    }

    public function getNumero() {
        return $this->numero;
    }

    //SETTERS
    //Solo se puede asignar una vez (lo usa el repositorio despues de insertar)
    public function setId_telefono($id_telefono) {
        if ($this->id_telefono !== null) {
            throw new ValidacionException('El teléfono ya tiene un id asignado.');
        }
        if ($id_telefono <= 0) {
            throw new ValidacionException('El id de teléfono no es válido.');
        }
        $this->id_telefono = $id_telefono;
    }

    //LA VARIABLE NUMERO NO TIENE SETTER. Para cambiarlo se usa quitarTelefono() y agregarTelefono() en Usuario.

    //VALIDADOR PRIVADO, hace validaciones simples a nivel de teléfono.
    private function validarNumero($numero) {
        $limpio = preg_replace('/[\s\-().]/', '', trim($numero));

        if ($limpio === '') {
            throw new ValidacionException('El número de teléfono es obligatorio.');
        }

        //OPCIONAL + AL PRINCIPIO Y DESPUES ENTRE 8 Y 15 DIGITOS
        if (!preg_match('/^\+?[0-9]{8,15}$/', $limpio)) {
            throw new ValidacionException('El teléfono debe tener entre 8 y 15 dígitos (puede empezar con +).');
        }

        return $limpio;
    }

}