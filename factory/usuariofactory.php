<?php
namespace KineDates\Factory;

use InvalidArgumentException;
use KineDates\Logica\Modelos\Administrador;
use KineDates\Logica\Modelos\Paciente;
use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Rol;
use KineDates\Logica\Modelos\Usuario;

//FACTORY: centraliza la creacion de los usuarios. Quien la usa pide el rol y los datos,
//y recibe un Usuario (en realidad un Paciente, Profesional o Administrador) sin conocer las clases concretas.
class UsuarioFactory {

    //$tipo es una constante de Rol (Rol::PACIENTE, Rol::PROFESIONAL, Rol::ADMINISTRADOR).
    //$datos es un array con las claves: id_usuario, nombre, apellido, correo, contrasena, activo, telefonos
    //y, solo para el profesional: matricula, descripcion, especialidades.
    //Si falta un dato obligatorio, la entidad lanza ValidacionException con el mensaje correspondiente.
    public static function crearUsuario(string $tipo, array $datos): Usuario {
        $id_usuario = $datos['id_usuario'] ?? null;
        $nombre = $datos['nombre'] ?? '';
        $apellido = $datos['apellido'] ?? '';
        $correo = $datos['correo'] ?? '';
        $contrasena = $datos['contrasena'] ?? '';
        $activo = $datos['activo'] ?? true;
        $telefonos = $datos['telefonos'] ?? array();

        switch (strtolower($tipo)) {
            case Rol::PACIENTE:
                return new Paciente($id_usuario, $nombre, $apellido, $correo, $contrasena, $activo, $telefonos);
            case Rol::PROFESIONAL:
                $matricula = $datos['matricula'] ?? '';
                $descripcion = $datos['descripcion'] ?? null;
                $especialidades = $datos['especialidades'] ?? array();
                return new Profesional($id_usuario, $nombre, $apellido, $correo, $contrasena, $matricula, $descripcion, $activo, $telefonos, $especialidades);
            case Rol::ADMINISTRADOR:
                return new Administrador($id_usuario, $nombre, $apellido, $correo, $contrasena, $activo, $telefonos);
            default:
                throw new InvalidArgumentException('Tipo de usuario no válido: ' . $tipo);
        }
    }

}