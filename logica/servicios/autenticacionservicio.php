<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Factory\UsuarioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IAutenticacionServicio;
use KineDates\Logica\Modelos\Paciente;
use KineDates\Logica\Modelos\Rol;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;

//Reglas de negocio del registro, el inicio y el cierre de sesion.
//Recibe el repositorio por el constructor, pero como INTERFAZ: no sabe si hay MySQL o cualquier otra cosa atras.
class AutenticacionServicio implements IAutenticacionServicio {

    const LARGO_MINIMO_CONTRASENA = 8;
    const LARGO_MAXIMO_CONTRASENA = 72; //limite de password_hash (bcrypt)

    private IUsuarioRepositorio $repositorio;

    public function __construct(IUsuarioRepositorio $repositorio) {
        $this->repositorio = $repositorio;
    }

    //REGISTRO (RF 001-01)
    public function registrarPaciente(string $nombre, string $apellido, string $correo, string $contrasena, string $telefono): Paciente {
        //1. Politica de contraseña (esto es regla del servicio, la entidad solo recibe el hash)
        $this->validarContrasena($contrasena);
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);

        //2. Creamos el paciente con la Factory. Las entidades validan nombre, apellido, correo y telefono
        //y lanzan ValidacionException si algo esta mal.
        $paciente = UsuarioFactory::crearUsuario(Rol::PACIENTE, array(
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => $correo,
            'contrasena' => $hash,
            'activo' => true,
            'telefonos' => array(new Telefono(null, $telefono))
        ));

        //3. Regla que cruza registros: el correo no puede estar repetido
        if ($this->repositorio->existeCorreo($paciente->getCorreo())) {
            throw new ValidacionException('Ya existe una cuenta con ese correo electrónico.');
        }

        //4. Guardamos (el repositorio le asigna el id al objeto)
        $this->repositorio->guardar($paciente);

        return $paciente;
    }

    //INICIO DE SESION (RF 001-02)
    public function iniciarSesion(string $correo, string $contrasena): ?Usuario {
        $usuario = $this->repositorio->buscarPorCorreo($correo);

        //Siempre devolvemos null, sin decir si fallo el correo, la contraseña o la cuenta inactiva
        if ($usuario === null || !$usuario->estaActivo() || !$usuario->verificarContrasena($contrasena)) {
            return null;
        }

        $this->abrirSesionPHP();
        session_regenerate_id(true); //evita que alguien reutilice un id de sesion viejo
        $_SESSION['id_usuario'] = $usuario->getId_usuario();

        return $usuario;
    }

    //USUARIO CON SESION ABIERTA (lo usan las pantallas que piden estar logueado)
    public function obtenerUsuarioActual(): ?Usuario {
        $this->abrirSesionPHP();
        if (empty($_SESSION['id_usuario'])) {
            return null;
        }
        $usuario = $this->repositorio->buscarPorId((int) $_SESSION['id_usuario']);
        //Si el usuario ya no existe o lo desactivaron, la sesion deja de valer
        if ($usuario === null || !$usuario->estaActivo()) {
            return null;
        }
        return $usuario;
    }

    //CIERRE DE SESION (RF 001-03)
    public function cerrarSesion(): void {
        $this->abrirSesionPHP();
        $_SESSION = array();
        session_destroy();
    }

    //METODOS PRIVADOS
    private function validarContrasena(string $contrasena): void {
        if ($contrasena === '') {
            throw new ValidacionException('La contraseña es obligatoria.');
        }
        if (strlen($contrasena) < self::LARGO_MINIMO_CONTRASENA) {
            throw new ValidacionException('La contraseña debe tener al menos ' . self::LARGO_MINIMO_CONTRASENA . ' caracteres.');
        }
        if (strlen($contrasena) > self::LARGO_MAXIMO_CONTRASENA) {
            throw new ValidacionException('La contraseña no puede superar los ' . self::LARGO_MAXIMO_CONTRASENA . ' caracteres.');
        }
    }

    private function abrirSesionPHP(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}