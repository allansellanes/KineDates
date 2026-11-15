<?php
require_once __DIR__ . '/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Ver turnos: el paciente ve los suyos y el administrador todos
if (!$usuario->tienePermiso(Permiso::CONSULTAR_TURNOS)) {
    redirigir('menu.php');
}

$filas = array();

try {
    $filas = ServicioFactory::crearTurnoServicio()->listarTurnos($usuario);
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('turnos.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
$volver = 'turnos.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>KineDates - Turnos</title>
</head>
<body>
    <p><a href="menu.php">&larr; Menú</a></p>
    <h1>Turnos</h1>

    <?php if ($mensaje_ok !== '') { ?><p><strong><?= h($mensaje_ok) ?></strong></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p><strong>Error:</strong> <?= h($mensaje_error) ?></p><?php } ?>

    <?php require __DIR__ . '/tabla_turnos.php'; ?>
</body>
</html>