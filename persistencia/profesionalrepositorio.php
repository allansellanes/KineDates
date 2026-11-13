<?php

//El namespace tiene que coincidir con la carpeta: persistencia/
namespace KineDates\Persistencia;

use KineDates\Logica\Modelos\Profesional;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\Interfaces\IProfesionalRepositorio;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;
use PDO;
use PDOException;

//Consultas propias de los profesionales (tablas profesional y profesional_especialidad).
//Para armar cada objeto Profesional completo (con telefonos y especialidades) usa el IUsuarioRepositorio,
//asi la logica de armado esta en un solo lugar.
class ProfesionalRepositorio implements IProfesionalRepositorio {

    private PDO $pdo;
    private IUsuarioRepositorio $usuarios;

    public function __construct(PDO $pdo, IUsuarioRepositorio $usuarios) {
        $this->pdo = $pdo;
        $this->usuarios = $usuarios;
    }

    public function existeMatricula(string $matricula, ?int $excluir_id = null): bool {
        //La matricula se guarda siempre en mayuscula
        $matricula = mb_strtoupper(trim($matricula));

        try {
            if ($excluir_id === null) {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM profesional WHERE matricula = ?');
                $consulta->execute(array($matricula));
            } else {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM profesional WHERE matricula = ? AND id_usuario <> ?');
                $consulta->execute(array($matricula, $excluir_id));
            }

            return (int)$consulta->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo comprobar la matrícula.');
        }
    }

    public function listarActivos(): array {
        return $this->armarLista('SELECT p.id_usuario FROM profesional p
            INNER JOIN usuario u ON u.id_usuario = p.id_usuario
            WHERE u.activo = 1
            ORDER BY u.apellido, u.nombre', array());
    }

    public function listarPorEspecialidad(int $id_especialidad): array {
        return $this->armarLista('SELECT p.id_usuario FROM profesional p
            INNER JOIN usuario u ON u.id_usuario = p.id_usuario
            INNER JOIN profesional_especialidad pe ON pe.id_profesional = p.id_usuario
            WHERE u.activo = 1 AND pe.id_especialidad = ?
            ORDER BY u.apellido, u.nombre', array($id_especialidad));
    }

    //AUXILIARES PRIVADOS
    //Primero se buscan los id y despues se arma cada profesional completo con el repositorio de usuarios
    private function armarLista(string $sql, array $parametros): array {
        try {
            $consulta = $this->pdo->prepare($sql);
            $consulta->execute($parametros);
            $ids = $consulta->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudieron listar los profesionales.');
        }

        $profesionales = array();
        foreach ($ids as $id) {
            $usuario = $this->usuarios->buscarPorId((int)$id);
            if ($usuario instanceof Profesional) {
                $profesionales[] = $usuario;
            }
        }
        return $profesionales;
    }

    private function errorBD(PDOException $e, string $mensaje): PersistenciaException {
        error_log($mensaje . ' ' . $e->getMessage());
        return new PersistenciaException($mensaje);
    }

}