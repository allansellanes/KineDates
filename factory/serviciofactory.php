<?php

//El namespace tiene que coincidir con la carpeta: factory/
namespace KineDates\Factory;

use InvalidArgumentException;
use KineDates\Logica\Interfaces\IAutenticacionServicio;
use KineDates\Logica\Interfaces\IDisponibilidadServicio;
use KineDates\Logica\Interfaces\IEspecialidadServicio;
use KineDates\Logica\Interfaces\IProfesionalServicio;
use KineDates\Logica\Interfaces\ITurnoServicio;
use KineDates\Logica\Interfaces\IUsuarioServicio;
use KineDates\Logica\Servicios\AutenticacionServicio;
use KineDates\Logica\Servicios\DisponibilidadServicio;
use KineDates\Logica\Servicios\EspecialidadServicio;
use KineDates\Logica\Servicios\ProfesionalServicio;
use KineDates\Logica\Servicios\TurnoServicio;
use KineDates\Logica\Servicios\UsuarioServicio;
use KineDates\Persistencia\ConexionDB;
use KineDates\Persistencia\DisponibilidadRepositorio;
use KineDates\Persistencia\EspecialidadRepositorio;
use KineDates\Persistencia\ProfesionalRepositorio;
use KineDates\Persistencia\TurnoRepositorio;
use KineDates\Persistencia\UsuarioRepositorio;

//FACTORY DE SERVICIOS: arma cada servicio con todo lo que necesita (conexion y repositorios)
//y lo devuelve como INTERFAZ. Las pantallas piden el servicio aca y no conocen PDO, repositorios ni clases concretas.
class ServicioFactory {

    //$tipo: 'autenticacion', 'usuario', 'especialidad', 'profesional', 'disponibilidad' o 'turno'
    public static function crearServicio(string $tipo) {
        switch (strtolower($tipo)) {
            case 'autenticacion':
                return self::crearAutenticacionServicio();
            case 'usuario':
                return self::crearUsuarioServicio();
            case 'especialidad':
                return self::crearEspecialidadServicio();
            case 'profesional':
                return self::crearProfesionalServicio();
            case 'disponibilidad':
                return self::crearDisponibilidadServicio();
            case 'turno':
                return self::crearTurnoServicio();
            default:
                throw new InvalidArgumentException('Servicio no válido: ' . $tipo);
        }
    }

    public static function crearAutenticacionServicio(): IAutenticacionServicio {
        return new AutenticacionServicio(self::usuarios());
    }

    public static function crearUsuarioServicio(): IUsuarioServicio {
        return new UsuarioServicio(self::usuarios());
    }

    public static function crearEspecialidadServicio(): IEspecialidadServicio {
        return new EspecialidadServicio(new EspecialidadRepositorio(self::conexion()));
    }

    public static function crearProfesionalServicio(): IProfesionalServicio {
        $usuarios = self::usuarios();
        return new ProfesionalServicio(
            $usuarios,
            new ProfesionalRepositorio(self::conexion(), $usuarios),
            new EspecialidadRepositorio(self::conexion())
        );
    }

    public static function crearDisponibilidadServicio(): IDisponibilidadServicio {
        return new DisponibilidadServicio(new DisponibilidadRepositorio(self::conexion()), new TurnoRepositorio(self::conexion()));
    }

    public static function crearTurnoServicio(): ITurnoServicio {
        return new TurnoServicio(
            new TurnoRepositorio(self::conexion()),
            self::usuarios(),
            new DisponibilidadRepositorio(self::conexion())
        );
    }

    //AUXILIARES PRIVADOS
    //La conexion sale del Singleton: siempre es la misma para todos los repositorios
    private static function conexion() {
        return ConexionDB::getInstance()->getConexion();
    }

    private static function usuarios(): UsuarioRepositorio {
        return new UsuarioRepositorio(self::conexion());
    }

}