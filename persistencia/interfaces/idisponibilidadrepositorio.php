<?php
namespace KineDates\Persistencia\Interfaces;

use KineDates\Logica\Modelos\Especialidad;

/*Contrato del acceso a datos de las especialidades (tabla especialidad).
Todos los metodos pueden lanzar PersistenciaException si falla la base de datos.*/
interface IEspecialidadRepositorio {

    //Inserta la especialidad y le asigna el id generado
    public function guardar(Especialidad $especialidad): void;

    public function buscarPorId(int $id_especialidad): ?Especialidad;

    /*Sirve para controlar que el nombre no este repetido (RF 002-05).
    Si se pasa $excluir_id se ignora esa especialidad (cuando se modifica su propio nombre).*/
    public function existeNombre(string $nombre, ?int $excluir_id = null): bool;

    //Devuelve un array con todas las especialidades
    public function listar(): array;

    //Devuelve un array solo con las especialidades activas (RF 002-02)
    public function listarActivas(): array;

    //Guarda los cambios de la especialidad (datos y activa)
    public function actualizar(Especialidad $especialidad): void;

}