<?php

//El namespace tiene que coincidir con la carpeta: logica/servicios/
namespace KineDates\Logica\Servicios;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Interfaces\IUsuarioServicio;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;

//Reglas de la gestion de usuarios (modulo 1): perfil propio y administracion de cuentas.
class UsuarioServicio implements IUsuarioServicio {

    private IUsuarioRepositorio $repositorio;

    public function __construct(IUsuarioRepositorio $repositorio) {
        $this->repositorio = $repositorio;
    }

    public function listarUsuarios(Usuario $actor): array {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_USUARIOS);
        return $this->repositorio->listar();
    }

    public function buscarUsuario(Usuario $actor, int $id_usuario): ?Usuario {
        if (!$this->esElMismo($actor, $id_usuario)) {
            $this->exigirPermiso($actor, Permiso::CONSULTAR_USUARIOS);
        }
        return $this->repositorio->buscarPorId($id_usuario);
    }

    public function modificarDatos(Usuario $actor, int $id_usuario, string $nombre, string $apellido, string $correo): void {
        $this->exigirMismoOAdmin($actor, $id_usuario);

        $usuario = $this->obtener($id_usuario);
        $usuario->setNombre($nombre);
        $usuario->setApellido($apellido);
        $usuario->setCorreo($correo);

        if ($this->repositorio->existeCorreo($usuario->getCorreo(), $id_usuario)) {
            throw new ValidacionException('Ya existe otra cuenta con ese correo electrónico.');
        }

        $this->repositorio->actualizar($usuario);
    }

    public function cambiarContrasena(Usuario $actor, string $contrasena_actual, string $contrasena_nueva): void {
        $usuario = $this->obtener($actor->getId_usuario());

        if (!$usuario->verificarContrasena($contrasena_actual)) {
            throw new ValidacionException('La contraseña actual no es correcta.');
        }
        PoliticaContrasena::validar($contrasena_nueva);

        $usuario->setContrasena(password_hash($contrasena_nueva, PASSWORD_DEFAULT));
        $this->repositorio->actualizar($usuario);
    }

    public function agregarTelefono(Usuario $actor, int $id_usuario, string $numero): void {
        $this->exigirMismoOAdmin($actor, $id_usuario);

        $usuario = $this->obtener($id_usuario);
        $usuario->agregarTelefono(new Telefono(null, $numero));
        $this->repositorio->actualizar($usuario);
    }

    public function quitarTelefono(Usuario $actor, int $id_usuario, string $numero): void {
        $this->exigirMismoOAdmin($actor, $id_usuario);

        $usuario = $this->obtener($id_usuario);
        if (count($usuario->getTelefonos()) <= 1) {
            throw new ValidacionException('Tiene que quedar al menos un teléfono.');
        }

        $usuario->quitarTelefono($numero);
        $this->repositorio->actualizar($usuario);
    }

    public function activarUsuario(Usuario $actor, int $id_usuario): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_USUARIOS);

        $usuario = $this->obtener($id_usuario);
        $usuario->activar();
        $this->repositorio->actualizar($usuario);
    }

    public function desactivarUsuario(Usuario $actor, int $id_usuario): void {
        $this->exigirPermiso($actor, Permiso::GESTIONAR_USUARIOS);

        if ($this->esElMismo($actor, $id_usuario)) {
            throw new ValidacionException('No podés desactivar tu propia cuenta.');
        }

        $usuario = $this->obtener($id_usuario);
        $usuario->desactivar();
        $this->repositorio->actualizar($usuario);
    }

    //AUXILIARES PRIVADOS
    private function esElMismo(Usuario $actor, int $id_usuario): bool {
        return $actor->getId_usuario() === $id_usuario;
    }

    private function exigirPermiso(Usuario $actor, string $permiso): void {
        if (!$actor->tienePermiso($permiso)) {
            throw new ValidacionException('No tenés permiso para realizar esta acción.');
        }
    }

    private function exigirMismoOAdmin(Usuario $actor, int $id_usuario): void {
        if (!$this->esElMismo($actor, $id_usuario)) {
            $this->exigirPermiso($actor, Permiso::GESTIONAR_USUARIOS);
        }
    }

    private function obtener(int $id_usuario): Usuario {
        $usuario = $this->repositorio->buscarPorId($id_usuario);
        if ($usuario === null) {
            throw new ValidacionException('El usuario no existe.');
        }
        return $usuario;
    }

}