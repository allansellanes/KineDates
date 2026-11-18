<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Agenda del profesional: sus turnos, con las acciones para confirmarlos, cancelarlos, reprogramarlos y marcarlos
if (!$usuario->tienePermiso(Permiso::CONSULTAR_AGENDA)) {
    redirigir('../menu.php');
}

$filas = array();

try {
    $filas = ServicioFactory::crearTurnoServicio()->listarTurnos($usuario);
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('agenda.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
$volver = 'agenda.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Mi agenda</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Mi agenda</h1>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <?php require __DIR__ . '/private_views/tabla_turnos.php'; ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>