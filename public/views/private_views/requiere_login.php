<?php
//Se incluye al principio de las pantallas que piden sesion iniciada:
//    require_once __DIR__ . '/private_views/requiere_login.php';
//Deja listas estas variables: $usuario (el usuario logueado), $mensaje_ok y $mensaje_error.
//Si no hay sesion, manda al login.

require_once __DIR__ . '/../../../config/autoload.php';
require_once __DIR__ . '/../../../config/config.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;

try {
    $usuario = ServicioFactory::crearAutenticacionServicio()->obtenerUsuarioActual();
} catch (Exception $e) {
    error_log('requiere_login.php: ' . $e->getMessage());
    die('Ocurrió un error inesperado. Intentá de nuevo más tarde.');
}

if ($usuario === null) {
    header('Location: ../login.php');
    exit;
}

//Mensaje que dejo la pantalla anterior antes de redirigir (se muestra una sola vez)
$mensaje_ok = $_SESSION['mensaje_ok'] ?? '';
unset($_SESSION['mensaje_ok']);
//Igual para un error que dejo una pantalla de accion (por ejemplo turno_accion.php)
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
unset($_SESSION['mensaje_error']);

//Escapa un texto para mostrarlo en HTML (evita que alguien meta codigo en un nombre, por ejemplo)
function h($texto) {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

//Guarda un mensaje para mostrarlo en la pantalla siguiente y redirige
function redirigir($destino, $mensaje = '') {
    if ($mensaje !== '') {
        $_SESSION['mensaje_ok'] = $mensaje;
    }
    header('Location: ' . $destino);
    exit;
}

//Igual que redirigir() pero deja un mensaje de error
function redirigir_error($destino, $mensaje) {
    $_SESSION['mensaje_error'] = $mensaje;
    header('Location: ' . $destino);
    exit;
}

//PROTECCION CSRF: cada formulario POST lleva un token secreto que solo conoce la sesion del usuario
function campo_csrf() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function verificar_csrf() {
    $enviado = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $enviado)) {
        throw new ValidacionException('La solicitud no es válida. Volvé a intentarlo.');
    }
}