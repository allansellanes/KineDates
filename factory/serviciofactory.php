<?php

//El namespace tiene que coincidir con la carpeta: factory/
namespace KineDates\Factory;

use InvalidArgumentException;
use KineDates\Logica\Interfaces\IAutenticacionServicio;
use KineDates\Logica\Servicios\AutenticacionServicio;
use KineDates\Persistencia\ConexionDB;
use KineDates\Persistencia\UsuarioRepositorio;

//FACTORY DE SERVICIOS: arma cada servicio con todo lo que necesita y lo devuelve como INTERFAZ.
//Las pantallas piden el servicio aca y no conocen PDO, repositorios ni clases concretas.
class ServicioFactory {

    //$tipo: 'autenticacion'
    public static function crearServicio(string $tipo) {
        switch (strtolower($tipo)) {
            case 'autenticacion':
                return self::crearAutenticacionServicio();
            default:
                throw new InvalidArgumentException('Servicio no válido: ' . $tipo);
        }
    }

    public static function crearAutenticacionServicio(): IAutenticacionServicio {
        $pdo = ConexionDB::getInstance()->getConexion();
        $repositorio = new UsuarioRepositorio($pdo);
        return new AutenticacionServicio($repositorio);
    }

}