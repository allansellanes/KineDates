<?php
namespace KineDates\Persistencia;

use KineDates\Factory\UsuarioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Especialidad;
use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Rol;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Logica\Modelos\Usuario;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\Interfaces\IUsuarioRepositorio;
use PDO;
use PDOException;

/*Trabaja con las tablas usuario, paciente, profesional, administrador, telefono y profesional_especialidad.
Recibe la conexion por el constructor (no crea ni busca la conexion por su cuenta).
Todo error de la base de datos se captura aca y sale como PersistenciaException.*/
class UsuarioRepositorio implements IUsuarioRepositorio {

    private PDO $pdo;

    //Trae el usuario y, con los LEFT JOIN, en que tabla de rol esta (la que no sea NULL es su rol)
    private const CONSULTA_BASE = 'SELECT u.id_usuario, u.nombre, u.apellido, u.email, u.contrasena, u.activo,
            pa.id_usuario AS es_paciente,
            pr.id_usuario AS es_profesional, pr.matricula, pr.descripcion,
            ad.id_usuario AS es_administrador
        FROM usuario u
        LEFT JOIN paciente pa ON pa.id_usuario = u.id_usuario
        LEFT JOIN profesional pr ON pr.id_usuario = u.id_usuario
        LEFT JOIN administrador ad ON ad.id_usuario = u.id_usuario';

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    //GUARDAR
    public function guardar(Usuario $usuario): void {
        if ($usuario->getId_usuario() !== null) {
            throw new PersistenciaException('El usuario ya está guardado.');
        }

        try {
            $this->pdo->beginTransaction();

            $consulta = $this->pdo->prepare('INSERT INTO usuario (nombre, apellido, email, contrasena, activo) VALUES (?, ?, ?, ?, ?)');
            $consulta->execute(array(
                $usuario->getNombre(),
                $usuario->getApellido(),
                $usuario->getCorreo(),
                $usuario->getContrasena(),
                $usuario->estaActivo() ? 1 : 0
            ));
            $id_usuario = (int)$this->pdo->lastInsertId();

            $this->insertarRol($usuario, $id_usuario);

            $ids_telefonos = array();
            foreach ($usuario->getTelefonos() as $telefono) {
                $ids_telefonos[] = $this->insertarTelefono($id_usuario, $telefono);
            }

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->deshacer();
            throw $this->errorBD($e, 'No se pudo guardar el usuario.');
        } catch (PersistenciaException $e) {
            $this->deshacer();
            throw $e;
        }

        //Los id se asignan a los objetos recien cuando ya se confirmo todo (si algo fallo, los objetos quedan como estaban)
        $usuario->setId_usuario($id_usuario);
        foreach ($usuario->getTelefonos() as $i => $telefono) {
            $telefono->setId_telefono($ids_telefonos[$i]);
        }
    }

    //BUSCAR
    public function buscarPorId(int $id_usuario): ?Usuario {
        try {
            $consulta = $this->pdo->prepare(self::CONSULTA_BASE . ' WHERE u.id_usuario = ?');
            $consulta->execute(array($id_usuario));
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);

            return $fila === false ? null : $this->armarUsuario($fila);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo buscar el usuario.');
        }
    }

    public function buscarPorCorreo(string $correo): ?Usuario {
        //El correo se guarda siempre en minuscula, asi que se busca igual
        $correo = mb_strtolower(trim($correo));

        try {
            $consulta = $this->pdo->prepare(self::CONSULTA_BASE . ' WHERE u.email = ?');
            $consulta->execute(array($correo));
            $fila = $consulta->fetch(PDO::FETCH_ASSOC);

            return $fila === false ? null : $this->armarUsuario($fila);
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo buscar el usuario.');
        }
    }

    public function existeCorreo(string $correo, ?int $excluir_id = null): bool {
        $correo = mb_strtolower(trim($correo));

        try {
            if ($excluir_id === null) {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM usuario WHERE email = ?');
                $consulta->execute(array($correo));
            } else {
                $consulta = $this->pdo->prepare('SELECT COUNT(*) FROM usuario WHERE email = ? AND id_usuario <> ?');
                $consulta->execute(array($correo, $excluir_id));
            }

            return (int)$consulta->fetchColumn() > 0;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo comprobar el correo.');
        }
    }

    public function listar(): array {
        try {
            $consulta = $this->pdo->query(self::CONSULTA_BASE . ' ORDER BY u.apellido, u.nombre');

            $usuarios = array();
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $usuarios[] = $this->armarUsuario($fila);
            }

            return $usuarios;
        } catch (PDOException $e) {
            throw $this->errorBD($e, 'No se pudo listar los usuarios.');
        }
    }

    //ACTUALIZAR
    //No cambia el rol del usuario: solo sus datos, su estado, sus telefonos y (si es profesional) su matricula y especialidades
    public function actualizar(Usuario $usuario): void {
        $id_usuario = $usuario->getId_usuario();
        if ($id_usuario === null) {
            throw new PersistenciaException('El usuario todavía no está guardado.');
        }

        try {
            $this->pdo->beginTransaction();

            $consulta = $this->pdo->prepare('UPDATE usuario SET nombre = ?, apellido = ?, email = ?, contrasena = ?, activo = ? WHERE id_usuario = ?');
            $consulta->execute(array(
                $usuario->getNombre(),
                $usuario->getApellido(),
                $usuario->getCorreo(),
                $usuario->getContrasena(),
                $usuario->estaActivo() ? 1 : 0,
                $id_usuario
            ));

            if ($usuario instanceof Profesional) {
                $consulta = $this->pdo->prepare('UPDATE profesional SET matricula = ?, descripcion = ? WHERE id_usuario = ?');
                $consulta->execute(array($usuario->getMatricula(), $usuario->getDescripcion(), $id_usuario));

                //Las especialidades se borran y se vuelven a insertar (la tabla intermedia no tiene id propio)
                $consulta = $this->pdo->prepare('DELETE FROM profesional_especialidad WHERE id_profesional = ?');
                $consulta->execute(array($id_usuario));
                $this->insertarEspecialidades($id_usuario, $usuario->getEspecialidades());
            }

            $telefonos_nuevos = $this->sincronizarTelefonos($id_usuario, $usuario->getTelefonos());

            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->deshacer();
            throw $this->errorBD($e, 'No se pudo actualizar el usuario.');
        } catch (PersistenciaException $e) {
            $this->deshacer();
            throw $e;
        }

        //A los telefonos que se acaban de insertar se les asigna su id
        foreach ($telefonos_nuevos as $nuevo) {
            $nuevo['telefono']->setId_telefono($nuevo['id']);
        }
    }

    //AUXILIARES PRIVADOS (escritura)
    private function insertarRol(Usuario $usuario, int $id_usuario): void {
        switch ($usuario->getRol()) {
            case Rol::PACIENTE:
                $consulta = $this->pdo->prepare('INSERT INTO paciente (id_usuario) VALUES (?)');
                $consulta->execute(array($id_usuario));
                break;
            case Rol::ADMINISTRADOR:
                $consulta = $this->pdo->prepare('INSERT INTO administrador (id_usuario) VALUES (?)');
                $consulta->execute(array($id_usuario));
                break;
            case Rol::PROFESIONAL:
                if (!($usuario instanceof Profesional)) {
                    throw new PersistenciaException('El usuario no es un profesional.');
                }
                $consulta = $this->pdo->prepare('INSERT INTO profesional (id_usuario, matricula, descripcion) VALUES (?, ?, ?)');
                $consulta->execute(array($id_usuario, $usuario->getMatricula(), $usuario->getDescripcion()));
                $this->insertarEspecialidades($id_usuario, $usuario->getEspecialidades());
                break;
            default:
                throw new PersistenciaException('El rol del usuario no es válido.');
        }
    }

    //Las especialidades tienen que estar guardadas antes (tener id), porque solo se crea el vinculo
    private function insertarEspecialidades(int $id_profesional, array $especialidades): void {
        $consulta = $this->pdo->prepare('INSERT INTO profesional_especialidad (id_profesional, id_especialidad) VALUES (?, ?)');

        foreach ($especialidades as $especialidad) {
            if ($especialidad->getId_especialidad() === null) {
                throw new PersistenciaException('La especialidad "' . $especialidad->getNombre() . '" todavía no está guardada.');
            }
            $consulta->execute(array($id_profesional, $especialidad->getId_especialidad()));
        }
    }

    //Devuelve el id que genero la base para el telefono
    private function insertarTelefono(int $id_usuario, Telefono $telefono): int {
        $consulta = $this->pdo->prepare('INSERT INTO telefono (id_usuario, numero) VALUES (?, ?)');
        $consulta->execute(array($id_usuario, $telefono->getNumero()));

        return (int)$this->pdo->lastInsertId();
    }

    //Deja en la base exactamente los telefonos del objeto: borra los que ya no estan y agrega los nuevos.
    //Devuelve los que inserto (con su id) para asignarselos al objeto despues del commit.
    private function sincronizarTelefonos(int $id_usuario, array $telefonos): array {
        $consulta = $this->pdo->prepare('SELECT numero FROM telefono WHERE id_usuario = ?');
        $consulta->execute(array($id_usuario));
        $guardados = $consulta->fetchAll(PDO::FETCH_COLUMN);

        $actuales = array();
        foreach ($telefonos as $telefono) {
            $actuales[] = $telefono->getNumero();
        }

        foreach ($guardados as $numero) {
            if (!in_array($numero, $actuales, true)) {
                $borrar = $this->pdo->prepare('DELETE FROM telefono WHERE id_usuario = ? AND numero = ?');
                $borrar->execute(array($id_usuario, $numero));
            }
        }

        $nuevos = array();
        foreach ($telefonos as $telefono) {
            if (!in_array($telefono->getNumero(), $guardados, true)) {
                $nuevos[] = array('telefono' => $telefono, 'id' => $this->insertarTelefono($id_usuario, $telefono));
            }
        }

        return $nuevos;
    }

    //AUXILIARES PRIVADOS (lectura)
    //Arma el objeto Usuario a partir de una fila de CONSULTA_BASE. Quien decide la clase es la Factory.
    private function armarUsuario(array $fila): Usuario {
        if ($fila['es_profesional'] !== null) {
            $rol = Rol::PROFESIONAL;
        } elseif ($fila['es_paciente'] !== null) {
            $rol = Rol::PACIENTE;
        } elseif ($fila['es_administrador'] !== null) {
            $rol = Rol::ADMINISTRADOR;
        } else {
            error_log('El usuario ' . $fila['id_usuario'] . ' no tiene un rol asignado.');
            throw new PersistenciaException('Hay un usuario sin rol asignado.');
        }

        $id_usuario = (int)$fila['id_usuario'];

        try {
            $datos = array(
                'id_usuario' => $id_usuario,
                'nombre' => $fila['nombre'],
                'apellido' => $fila['apellido'],
                'correo' => $fila['email'],
                'contrasena' => $fila['contrasena'],
                'activo' => (bool)$fila['activo'],
                'telefonos' => $this->cargarTelefonos($id_usuario)
            );

            if ($rol === Rol::PROFESIONAL) {
                $datos['matricula'] = $fila['matricula'];
                $datos['descripcion'] = $fila['descripcion'];
                $datos['especialidades'] = $this->cargarEspecialidades($id_usuario);
            }

            return UsuarioFactory::crearUsuario($rol, $datos);
        } catch (ValidacionException $e) {
            //Un dato guardado en la base no cumple las reglas de la entidad: se registra y se avisa en forma generica
            error_log('Datos inválidos en el usuario ' . $id_usuario . ': ' . $e->getMessage());
            throw new PersistenciaException('Los datos guardados de un usuario no son válidos.');
        }
    }

    private function cargarTelefonos(int $id_usuario): array {
        $consulta = $this->pdo->prepare('SELECT id_telefono, numero FROM telefono WHERE id_usuario = ? ORDER BY id_telefono');
        $consulta->execute(array($id_usuario));

        $telefonos = array();
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $telefonos[] = new Telefono((int)$fila['id_telefono'], $fila['numero']);
        }

        return $telefonos;
    }

    private function cargarEspecialidades(int $id_profesional): array {
        $consulta = $this->pdo->prepare('SELECT e.id_especialidad, e.nombre, e.descripcion, e.activa, e.id_administrador
            FROM especialidad e
            INNER JOIN profesional_especialidad pe ON pe.id_especialidad = e.id_especialidad
            WHERE pe.id_profesional = ?
            ORDER BY e.nombre');
        $consulta->execute(array($id_profesional));

        $especialidades = array();
        foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $especialidades[] = new Especialidad((int)$fila['id_especialidad'], $fila['nombre'], $fila['descripcion'], (int)$fila['id_administrador'], (bool)$fila['activa']);
        }

        return $especialidades;
    }

    //AUXILIARES PRIVADOS (errores)
    private function deshacer(): void {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    //El detalle tecnico va al log; al usuario le llega solo un mensaje generico.
    //El codigo 23000 es una violacion de restriccion (por ejemplo un correo o una matricula repetidos).
    private function errorBD(PDOException $e, string $mensaje): PersistenciaException {
        error_log($mensaje . ' ' . $e->getMessage());

        if ($e->getCode() === '23000') {
            return new PersistenciaException($mensaje . ' Ya existe un registro con esos datos (correo o matrícula repetidos).');
        }

        return new PersistenciaException($mensaje);
    }

}