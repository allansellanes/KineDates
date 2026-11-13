<?php

//El namespace tiene que coincidir con la carpeta: persistencia/interfaces/
namespace KineDates\Persistencia\Interfaces;

use KineDates\Logica\Modelos\Disponibilidad;

//Contrato del acceso a datos de la disponibilidad horaria (tabla disponibilidad).
//Todos los metodos pueden lanzar PersistenciaException si falla la base de datos.
interface IDisponibilidadRepositorio {

    //Inserta la disponibilidad y le asigna el id generado
    public function guardar(Disponibilidad $disponibilidad): void;

    public function buscarPorId(int $id_disponibilidad): ?Disponibilidad;

    //Devuelve un array con las disponibilidades de un profesional, ordenadas por dia y hora de inicio
    public function listarPorProfesional(int $id_profesional): array;

    //Guarda los cambios de la disponibilidad
    public function actualizar(Disponibilidad $disponibilidad): void;

    //Borra la disponibilidad (RF 003-02)
    public function eliminar(int $id_disponibilidad): void;

}