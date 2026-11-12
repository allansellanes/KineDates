<?php
namespace KineDates\Persistencia\Interfaces;

/*Consultas propias de los profesionales (tablas profesional y profesional_especialidad).
Guardar y buscar un profesional por id se hace con IUsuarioRepositorio, porque un profesional es un usuario.
Todos los metodos pueden lanzar PersistenciaException si falla la base de datos.*/
interface IProfesionalRepositorio {

    /*Sirve para controlar que la matricula no este repetida (RF 002-03).
    Si se pasa $excluir_id se ignora ese profesional (cuando se modifica su propia matricula).*/
    public function existeMatricula(string $matricula, ?int $excluir_id = null): bool;

    //Devuelve un array de Profesional con las cuentas activas (RF 002-01)
    public function listarActivos(): array;

    //Devuelve un array de Profesional activos que tienen esa especialidad (RF 002-01 y 002-02)
    public function listarPorEspecialidad(int $id_especialidad): array;

}