<?php

//El namespace tiene que coincidir con la carpeta: persistencia/
namespace KineDates\Persistencia;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Disponibilidad;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\Interfaces\IDisponibilidadRepositorio;
use PDO;
use PDOException;

//Trabaja con la tabla disponibilidad. Recibe la conexion por el constructor.
//Todo error de la base de datos se captura aca y sale como PersistenciaException.
class DisponibilidadRepositorio implements IDisponibilidadRepositorio {

    private PDO $pdo;

    private const COLUMNAS = 'id_disponibilidad, dia_semana, hora_inicio, hora_fin, duracion_turno, id_profesional';

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function guardar(Disponibilidad $disponibilidad): void {
        if ($disponibilidad->getId_disponibilidad() !== null) {
            throw new PersistenciaException('La disponibilidad ya está guardada.');
        }

        try {
            $consulta = $this->pdo->prepare('INSERT INTO disponibilidad (dia_semana, hora_inicio, hora_fin, duracion_turno, id_profesional) VALUES (?, ?, ?, ?, ?)');
            $consulta->execute(array(
                $disponibilidad->getDia_semana(),
                $disponibilidad->getHora_inicio(),
                $disponibilidad->getHora_fin(),
                $disponibilidad->getDuracion_turno(),
                $disponibilidad->getId_profesional()
            ));
            $disponibilidad->setId_disponibilidad((int)$this->pdo->lastInsertId());
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo guardar la disponibilidad.');
        }
    }

    public function buscarPorId(int $id_disponibilidad): ?Disponibilidad {
        try {
            $consulta = $this->pdo->prepare('SELECT ' . self::COLUMNAS . ' FROM disponibilidad WHERE id_disponibilidad = ?');
            $consulta->execute(array($id_disponibilidad));
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);

            return $fila === false ? null : $this->armar($fila);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo buscar la disponibilidad.');
        }
    }

    public function listarPorProfesional(int $id_profesional): array {
        try {
            $consulta = $this->pdo->prepare('SELECT ' . self::COLUMNAS . ' FROM disponibilidad WHERE id_profesional = ? ORDER BY dia_semana, hora_inicio');
            $consulta->execute(array($id_profesional));

            $disponibilidades = array();
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $disponibilidades[] = $this->armar($fila);
            }
            return $disponibilidades;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo listar la disponibilidad.');
        }
    }

    public function actualizar(Disponibilidad $disponibilidad): void {
        if ($disponibilidad->getId_disponibilidad() === null) {
            throw new PersistenciaException('La disponibilidad todavía no está guardada.');
        }

        try {
            $consulta = $this->pdo->prepare('UPDATE disponibilidad SET dia_semana = ?, hora_inicio = ?, hora_fin = ?, duracion_turno = ? WHERE id_disponibilidad = ?');
            $consulta->execute(array(
                $disponibilidad->getDia_semana(),
                $disponibilidad->getHora_inicio(),
                $disponibilidad->getHora_fin(),
                $disponibilidad->getDuracion_turno(),
                $disponibilidad->getId_disponibilidad()
            ));
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo modificar la disponibilidad.');
        }
    }

    public function eliminar(int $id_disponibilidad): void {
        try {
            $consulta = $this->pdo->prepare('DELETE FROM disponibilidad WHERE id_disponibilidad = ?');
            $consulta->execute(array($id_disponibilidad));
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo eliminar la disponibilidad.');
        }
    }

    //AUXILIARES PRIVADOS
    private function armar(array $fila): Disponibilidad {
        try {
            return new Disponibilidad((int)$fila['id_disponibilidad'], $fila['dia_semana'], $fila['hora_inicio'], $fila['hora_fin'], $fila['duracion_turno'], (int)$fila['id_profesional']);
        } catch (ValidacionException $e) {
            error_log('Datos inválidos en la disponibilidad ' . $fila['id_disponibilidad'] . ': ' . $e->getMessage());
            throw new PersistenciaException('Los datos guardados de una disponibilidad no son válidos.');
        }
    }

    private function errorBD(PDOException $e, string $mensaje): PersistenciaException {
        error_log($mensaje . ' ' . $e->getMessage());
        return new PersistenciaException($mensaje);
    }

}