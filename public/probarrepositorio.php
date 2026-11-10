<?php

//PRUEBA TEMPORAL del UsuarioRepositorio contra la base de datos real (se borra despues).
//Va en public/. Crea un paciente de prueba, lo lee, lo modifica y al final lo borra.

use KineDates\Logica\Modelos\Paciente;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Persistencia\ConexionDB;
use KineDates\Persistencia\Excepciones\PersistenciaException;
use KineDates\Persistencia\UsuarioRepositorio;

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

try {
    $pdo = ConexionDB::getInstance()->getConexion();
    $repositorio = new UsuarioRepositorio($pdo);

    //El correo es distinto en cada ejecucion para que no choque con el UNIQUE
    $correo = 'prueba_' . uniqid() . '@example.com';
    $hash = password_hash('password123', PASSWORD_DEFAULT);

    //PRUEBA 1: guardar
    $paciente = new Paciente(null, 'Juan', 'Perez', $correo, $hash);
    $paciente->agregarTelefono(new Telefono(null, '099 123 456'));

    echo 'Existe el correo antes de guardar: ' . ($repositorio->existeCorreo($correo) ? 'si' : 'no') . '<br>';
    $repositorio->guardar($paciente);
    echo 'Guardado con id: ' . $paciente->getId_usuario() . '<br>';
    echo 'Existe el correo despues de guardar: ' . ($repositorio->existeCorreo($correo) ? 'si' : 'no') . '<br><br>';

    //PRUEBA 2: leer (tiene que volver como Paciente, con su telefono)
    $leido = $repositorio->buscarPorId($paciente->getId_usuario());
    echo 'Leido: ' . $leido->getNombreCompleto() . ' - Rol: ' . $leido->getRol() . '<br>';
    echo 'Telefonos: ' . count($leido->getTelefonos()) . ' (' . $leido->getTelefonos()[0]->getNumero() . ')<br>';
    $por_correo = $repositorio->buscarPorCorreo($correo);
    echo 'Buscado por correo, mismo id: ' . ($por_correo->getId_usuario() === $paciente->getId_usuario() ? 'si' : 'no') . '<br><br>';

    //PRUEBA 3: correo repetido (tiene que fallar con PersistenciaException)
    try {
        $repetido = new Paciente(null, 'Otro', 'Usuario', $correo, $hash);
        $repositorio->guardar($repetido);
        echo 'ERROR: dejo guardar un correo repetido<br>';
    } catch (PersistenciaException $e) {
        echo 'Correo repetido, error esperado: ' . $e->getMessage() . '<br><br>';
    }

    //PRUEBA 4: actualizar
    $leido->desactivar();
    $leido->agregarTelefono(new Telefono(null, '098 765 432'));
    $repositorio->actualizar($leido);
    $actualizado = $repositorio->buscarPorId($paciente->getId_usuario());
    echo 'Despues de actualizar, activo: ' . ($actualizado->estaActivo() ? 'si' : 'no') . ' (tiene que ser no)<br>';
    echo 'Telefonos: ' . count($actualizado->getTelefonos()) . ' (tienen que ser 2)<br><br>';

    //PRUEBA 5: listar
    echo 'Usuarios en la base: ' . count($repositorio->listar()) . '<br><br>';

    //LIMPIEZA: borra el paciente de prueba
    $id = $paciente->getId_usuario();
    $pdo->prepare('DELETE FROM telefono WHERE id_usuario = ?')->execute(array($id));
    $pdo->prepare('DELETE FROM paciente WHERE id_usuario = ?')->execute(array($id));
    $pdo->prepare('DELETE FROM usuario WHERE id_usuario = ?')->execute(array($id));
    echo 'Paciente de prueba borrado.';
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}