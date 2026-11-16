<?php

//El namespace tiene que coincidir con la carpeta: persistencia/
namespace KineDates\Persistencia;

use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\HistorialTurno;
use KineDates\Logica\Modelos\Turno;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\Interfaces\ITurnoRepositorio;
use PDO;
use PDOException;
use Throwable;

//Trabaja con las tablas turno e historial_turno. Recibe la conexion por el constructor.
//Todo error de la base de datos se captura aca y sale como PersistenciaException.
class TurnoRepositorio implements ITurnoRepositorio {

    private PDO $pdo;

    private const COLUMNAS = 't.id_turno, t.fecha, t.hora_inicio, t.motivo_consulta, t.id_paciente, t.id_profesional, t.id_especialidad, t.id_estado_turno';

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function guardar(Turno $turno): void {
        if ($turno->getId_turno() !== null) {
            throw new PersistenciaException('El turno ya está guardado.');
        }

        try {
            $consulta = $this->pdo->prepare('INSERT INTO turno (fecha, hora_inicio, motivo_consulta, id_paciente, id_profesional, id_especialidad, id_estado_turno) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $consulta->execute(array(
                $turno->getFecha(),
                $turno->getHora_inicio(),
                $turno->getMotivo_consulta(),
                $turno->getId_paciente(),
                $turno->getId_profesional(),
                $turno->getId_especialidad(),
                $turno->getId_estado_turno()
            ));
            $turno->setId_turno((int)$this->pdo->lastInsertId());
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo guardar el turno.');
        }
    }

    public function buscarPorId(int $id_turno): ?Turno {
        try {
            $consulta = $this->pdo->prepare('SELECT ' . self::COLUMNAS . ' FROM turno t WHERE t.id_turno = ?');
            $consulta->execute(array($id_turno));
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);

            return $fila === false ? null : $this->armarTurno($fila);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo buscar el turno.');
        }
    }

    public function actualizar(Turno $turno): void {
        if ($turno->getId_turno() === null) {
            throw new PersistenciaException('El turno todavía no está guardado.');
        }

        try {
            $consulta = $this->pdo->prepare('UPDATE turno SET fecha = ?, hora_inicio = ?, id_estado_turno = ? WHERE id_turno = ?');
            $consulta->execute(array($turno->getFecha(), $turno->getHora_inicio(), $turno->getId_estado_turno(), $turno->getId_turno()));
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo modificar el turno.');
        }
    }

    public function guardarHistorial(HistorialTurno $registro): void {
        if ($registro->getId_registro() !== null) {
            throw new PersistenciaException('El registro de historial ya está guardado.');
        }

        try {
            $consulta = $this->pdo->prepare('INSERT INTO historial_turno (accion, fecha_registro, fecha_anterior, hora_anterior, id_turno, id_usuario, id_estado_anterior, id_estado_nuevo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $consulta->execute(array(
                $registro->getAccion(),
                $registro->getFecha_registro(),
                $registro->getFecha_anterior(),
                $registro->getHora_anterior(),
                $registro->getId_turno(),
                $registro->getId_usuario(),
                $registro->getId_estado_anterior(),
                $registro->getId_estado_nuevo()
            ));
            $registro->setId_registro((int)$this->pdo->lastInsertId());
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo guardar el historial del turno.');
        }
    }

    public function existeTurnoActivo(int $id_profesional, string $fecha, string $hora, ?int $excluir_id = null): bool {
        try {
            $sql = 'SELECT COUNT(*) FROM turno WHERE id_profesional = ? AND fecha = ? AND hora_inicio = ? AND id_estado_turno IN (1, 2)';
            $parametros = array($id_profesional, $fecha, $hora);

            if ($excluir_id !== null) {
                $sql .= ' AND id_turno <> ?';
                $parametros[] = $excluir_id;
            }

            $consulta = $this->pdo->prepare($sql);
            $consulta->execute($parametros);
            return (int)$consulta->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo comprobar la disponibilidad del horario.');
        }
    }

    public function listarActivosFuturos(int $id_profesional): array {
        try {
            $consulta = $this->pdo->prepare('SELECT ' . self::COLUMNAS . ' FROM turno t WHERE t.id_profesional = ? AND t.fecha >= ? AND t.id_estado_turno IN (1, 2) ORDER BY t.fecha, t.hora_inicio');
            $consulta->execute(array($id_profesional, date('Y-m-d')));

            $turnos = array();
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $turnos[] = $this->armarTurno($fila);
            }
            return $turnos;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudieron consultar los turnos del profesional.');
        }
    }

    public function horasOcupadas(int $id_profesional, string $fecha): array {
        try {
            $consulta = $this->pdo->prepare('SELECT hora_inicio FROM turno WHERE id_profesional = ? AND fecha = ? AND id_estado_turno IN (1, 2)');
            $consulta->execute(array($id_profesional, $fecha));

            $horas = array();
            foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $hora) {
                $horas[] = substr($hora, 0, 5);
            }
            return $horas;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudieron consultar los horarios ocupados.');
        }
    }

    public function listarDetalle(?int $id_paciente, ?int $id_profesional): array {
        try {
            $sql = 'SELECT ' . self::COLUMNAS . ',
                           up.nombre AS pac_nombre, up.apellido AS pac_apellido,
                           ur.nombre AS pro_nombre, ur.apellido AS pro_apellido,
                           e.nombre AS esp_nombre
                    FROM turno t
                    JOIN usuario up ON up.id_usuario = t.id_paciente
                    JOIN usuario ur ON ur.id_usuario = t.id_profesional
                    JOIN especialidad e ON e.id_especialidad = t.id_especialidad
                    WHERE 1 = 1';
            list($filtro, $parametros) = $this->filtros($id_paciente, $id_profesional);

            $consulta = $this->pdo->prepare($sql . $filtro . ' ORDER BY t.fecha, t.hora_inicio, t.id_turno');
            $consulta->execute($parametros);

            $lista = array();
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $lista[] = array(
                    'turno' => $this->armarTurno($fila),
                    'paciente' => $fila['pac_nombre'] . ' ' . $fila['pac_apellido'],
                    'profesional' => $fila['pro_nombre'] . ' ' . $fila['pro_apellido'],
                    'especialidad' => $fila['esp_nombre']
                );
            }
            return $lista;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudieron listar los turnos.');
        }
    }

    public function listarHistorial(?int $id_paciente, ?int $id_profesional): array {
        try {
            $sql = 'SELECT h.id_registro, h.accion, h.fecha_registro, h.fecha_anterior, h.hora_anterior, h.id_turno, h.id_usuario, h.id_estado_anterior, h.id_estado_nuevo,
                           t.fecha AS fecha_turno, t.hora_inicio AS hora_turno,
                           up.nombre AS pac_nombre, up.apellido AS pac_apellido,
                           ur.nombre AS pro_nombre, ur.apellido AS pro_apellido,
                           ua.nombre AS act_nombre, ua.apellido AS act_apellido
                    FROM historial_turno h
                    JOIN turno t ON t.id_turno = h.id_turno
                    JOIN usuario up ON up.id_usuario = t.id_paciente
                    JOIN usuario ur ON ur.id_usuario = t.id_profesional
                    JOIN usuario ua ON ua.id_usuario = h.id_usuario
                    WHERE 1 = 1';
            list($filtro, $parametros) = $this->filtros($id_paciente, $id_profesional);

            $consulta = $this->pdo->prepare($sql . $filtro . ' ORDER BY h.fecha_registro DESC, h.id_registro DESC');
            $consulta->execute($parametros);

            $lista = array();
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                try {
                    $registro = new HistorialTurno((int)$fila['id_registro'], $fila['accion'], $fila['fecha_registro'], $fila['fecha_anterior'], $fila['hora_anterior'],
                        (int)$fila['id_turno'], (int)$fila['id_usuario'], $fila['id_estado_anterior'] === null ? null : (int)$fila['id_estado_anterior'], (int)$fila['id_estado_nuevo']);
                } catch (ValidacionException $e) {
                    error_log('Datos inválidos en el historial ' . $fila['id_registro'] . ': ' . $e->getMessage());
                    throw new PersistenciaException('Los datos guardados de un registro de historial no son válidos.');
                }
                $lista[] = array(
                    'registro' => $registro,
                    'paciente' => $fila['pac_nombre'] . ' ' . $fila['pac_apellido'],
                    'profesional' => $fila['pro_nombre'] . ' ' . $fila['pro_apellido'],
                    'usuario' => $fila['act_nombre'] . ' ' . $fila['act_apellido'],
                    'fecha_turno' => $fila['fecha_turno'],
                    'hora_turno' => substr($fila['hora_turno'], 0, 5)
                );
            }
            return $lista;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo listar el historial.');
        }
    }

    public function ejecutarEnTransaccion(callable $operacion) {
        try {
            $this->pdo->beginTransaction();
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo iniciar la operación.');
        }

        try {
            $resultado = $operacion();
            $this->pdo->commit();
            return $resultado;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    //AUXILIARES PRIVADOS
    //Arma el WHERE opcional por paciente y/o profesional (el alias t es el de la tabla turno)
    private function filtros(?int $id_paciente, ?int $id_profesional): array {
        $sql = '';
        $parametros = array();

        if ($id_paciente !== null) {
            $sql .= ' AND t.id_paciente = ?';
            $parametros[] = $id_paciente;
        }
        if ($id_profesional !== null) {
            $sql .= ' AND t.id_profesional = ?';
            $parametros[] = $id_profesional;
        }
        return array($sql, $parametros);
    }

    private function armarTurno(array $fila): Turno {
        try {
            return new Turno((int)$fila['id_turno'], $fila['fecha'], $fila['hora_inicio'], $fila['motivo_consulta'], (int)$fila['id_paciente'], (int)$fila['id_profesional'], (int)$fila['id_especialidad'], (int)$fila['id_estado_turno']);
        } catch (ValidacionException $e) {
            error_log('Datos inválidos en el turno ' . $fila['id_turno'] . ': ' . $e->getMessage());
            throw new PersistenciaException('Los datos guardados de un turno no son válidos.');
        }
    }

    private function errorBD(PDOException $e, string $mensaje): PersistenciaException {
        error_log($mensaje . ' ' . $e->getMessage());
        return new PersistenciaException($mensaje);
    }

}