<?php

namespace KineDates\Persistencia\Interfaces;

use KineDates\Logica\Modelos\Usuario;

/*Contrato del acceso a datos de los usuarios (tablas usuario, paciente, profesional, administrador y telefono).
Todos los metodos pueden lanzar PersistenciaException si falla la base de datos.*/
interface IUsuarioRepositorio {

    //Inserta el usuario con su rol y sus telefonos (en una transaccion) y le asigna el id generado
    public function guardar(Usuario $usuario): void;

    //Devuelve el usuario (Paciente, Profesional o Administrador segun su rol) o null si no existe
    public function buscarPorId(int $id_usuario): ?Usuario;

    public function buscarPorCorreo(string $correo): ?Usuario;

    /*Sirve para controlar que el correo no este repetido.
    Si se pasa $excluir_id se ignora ese usuario (cuando se modifica su propio correo).*/
    public function existeCorreo(string $correo, ?int $excluir_id = null): bool;

    //Devuelve un array con todos los usuarios
    public function listar(): array;

    //Guarda los cambios del usuario (datos, activo y telefonos)
    public function actualizar(Usuario $usuario): void;

}