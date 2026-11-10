<?php

//PRUEBA TEMPORAL del registro y login. Va en public/ y se borra despues.

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Persistencia\ConexionDB;

//La sesion se abre ANTES de imprimir nada (si no, PHP avisa 'headers already sent')
session_start();

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

$correo = 'auth_' . uniqid() . '@example.com';

try {
    $auth = ServicioFactory::crearAutenticacionServicio();

    //1. Contraseña corta -> error de validacion
    try {
        $auth->registrarPaciente('Ana', 'Lopez', $correo, '123', '099123456');
        echo "ERROR: acepto una contraseña corta<br>";
    } catch (ValidacionException $e) {
        echo "Contraseña corta, error esperado: " . $e->getMessage() . "<br>";
    }

    //2. Registro correcto
    $paciente = $auth->registrarPaciente('Ana', 'Lopez', $correo, 'clave12345', '099123456');
    echo "Registrado con id: " . $paciente->getId_usuario() . "<br>";

    //3. Correo repetido -> error de validacion
    try {
        $auth->registrarPaciente('Ana', 'Lopez', strtoupper($correo), 'clave12345', '099123456');
        echo "ERROR: acepto un correo repetido<br>";
    } catch (ValidacionException $e) {
        echo "Correo repetido, error esperado: " . $e->getMessage() . "<br>";
    }

    //4. Login incorrecto y correcto
    echo "Login con clave mala: " . ($auth->iniciarSesion($correo, 'otraclave1') === null ? 'null (bien)' : 'ERROR') . "<br>";
    echo "Login con correo inexistente: " . ($auth->iniciarSesion('no_existe@example.com', 'clave12345') === null ? 'null (bien)' : 'ERROR') . "<br>";
    $usuario = $auth->iniciarSesion($correo, 'clave12345');
    echo "Login correcto: " . ($usuario !== null ? $usuario->getNombreCompleto() . ' - ' . $usuario->getRol() : 'ERROR') . "<br>";
    echo "En sesion: id_usuario = " . ($_SESSION['id_usuario'] ?? 'nada') . "<br>";

    //5. Cierre de sesion
    $auth->cerrarSesion();
    echo "Despues de cerrar sesion: " . (empty($_SESSION['id_usuario']) ? 'sin sesion (bien)' : 'ERROR') . "<br>";

    //6. Limpieza
    $pdo = ConexionDB::getInstance()->getConexion();
    $id = $paciente->getId_usuario();
    $pdo->prepare('DELETE FROM telefono WHERE id_usuario = ?')->execute(array($id));
    $pdo->prepare('DELETE FROM paciente WHERE id_usuario = ?')->execute(array($id));
    $pdo->prepare('DELETE FROM usuario WHERE id_usuario = ?')->execute(array($id));
    echo "Paciente de prueba borrado.<br>";

} catch (Exception $e) {
    echo "Error inesperado: " . get_class($e) . " - " . $e->getMessage();
}