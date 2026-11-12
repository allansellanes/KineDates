<?php
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

use KineDates\Factory\ServicioFactory;

//Solo se cierra la sesion por POST (el boton del menu). Si alguien entra escribiendo la URL, vuelve al menu.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: menu.php');
    exit;
}

try {
    $auth = ServicioFactory::crearAutenticacionServicio();
    $auth->cerrarSesion();
} catch (Exception $e) {
    error_log('logout.php: ' . $e->getMessage());
}

header('Location: login.php');
exit;