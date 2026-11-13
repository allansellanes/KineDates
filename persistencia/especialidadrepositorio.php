<?php

//El namespace tiene que coincidir con la carpeta: persistencia/
namespace KineDates\Persistencia;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Especialidad;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\Interfaces\IEspecialidadRepositorio;
use PDO;
use PDOException;

//Trabaja con la tabla especialidad. Recibe la conexion por el constructor.
//Todo error de la base de datos se captura aca y sale como PersistenciaException.
class EspecialidadRepositorio implements IEspecialidadRepositorio {

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function guardar(Especialidad $especialidad): void {
        if ($especialidad->getId_especialidad() !== null) {
            throw new PersistenciaException('La especialidad ya está guardada.');
        }

        try {
            $consulta = $this->pdo->prepare('INSERT INTO especialidad (nombre, descripcion, activa, id_administrador) VALUES (?, ?, ?, ?)');
            $consulta->execute(array(
                $especialidad->getNombre(),
                $especialidad->getDescripcion(),
                $especialidad->estaActiva() ? 1 : 0,
                $especialidad->getId_administrador()
            ));
            $especialidad->setId_especialidad((int)$this->pdo->lastInsertId());
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo guardar la especialidad.');
        }
    }

    public function buscarPorId(int $id_especialidad): ?Especialidad {
        try {
            $consulta = $this->pdo->prepare('SELECT id_especialidad, nombre, descripcion, activa, id_administrador FROM especialidad WHERE id_especialidad = ?');
            $consulta->execute(array($id_especialidad));
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);

            return $fila === false ? null : $this->armar($fila);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo buscar la especialidad.');
        }
    }

    public function existeNombre(string $nombre, ?int $excluir_id = null): bool {
        //Se compara sin distinguir mayusculas
        $nombre = mb_strtolower(trim($nombre));

        try {
            if ($excluir_id === null) {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM especialidad WHERE LOWER(nombre) = ?');
                $consulta->execute(array($nombre));
            } else {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM especialidad WHERE LOWER(nombre) = ? AND id_especialidad <> ?');
                $consulta->execute(array($nombre, $excluir_id));
            }

            return (int)$consulta->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo comprobar el nombre de la especialidad.');
        }
    }

    public function listar(): array {
        return $this->listarConFiltro('SELECT id_especialidad, nombre, descripcion, activa, id_administrador FROM especialidad ORDER BY nombre');
    }

    public function listarActivas(): array {
        return $this->listarConFiltro('SELECT id_especialidad, nombre, descripcion, activa, id_administrador FROM especialidad WHERE activa = 1 ORDER BY nombre');
    }

    public function actualizar(Especialidad $especialidad): void {
        if ($especialidad->getId_especialidad() === null) {
            throw new PersistenciaException('La especialidad todavía no está guardada.');
        }

        try {
            $consulta = $this->pdo->prepare('UPDATE especialidad SET nombre = ?, descripcion = ?, activa = ? WHERE id_especialidad = ?');
            $consulta->execute(array(
                $especialidad->getNombre(),
                $especialidad->getDescripcion(),
                $especialidad->estaActiva() ? 1 : 0,
                $especialidad->getId_especialidad()
            ));
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo modificar la especialidad.');
        }
    }

    //AUXILIARES PRIVADOS
    private function listarConFiltro(string $sql): array {
        try {
            $especialidades = array();
            foreach ($this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $especialidades[] = $this->armar($fila);
            }
            return $especialidades;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudieron listar las especialidades.');
        }
    }

    private function armar(array $fila): Especialidad {
        try {
            return new Especialidad((int)$fila['id_especialidad'], $fila['nombre'], $fila['descripcion'], (int)$fila['id_administrador'], (bool)$fila['activa']);
        } catch (ValidacionException $e) {
            error_log('Datos inválidos en la especialidad ' . $fila['id_especialidad'] . ': ' . $e->getMessage());
            throw new PersistenciaException('Los datos guardados de una especialidad no son válidos.');
        }
    }

    private function errorBD(PDOException $e, string $mensaje): PersistenciaException {
        error_log($mensaje . ' ' . $e->getMessage());

        if ($e->getCode() === '23000') {
            return new PersistenciaException($mensaje . ' Ya existe un registro con esos datos.');
        }

        return new PersistenciaException($mensaje);
    }

}