<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Disponibilidad de un profesional, vista por el paciente: ?id=<id del profesional>
if (!$usuario->tienePermiso(Permiso::CONSULTAR_DISPONIBILIDAD)) {
    redirigir('../menu.php');
}

$id_profesional = (int)($_GET['id'] ?? 0);
$profesional = null;
$disponibilidades = array();

try {
    $profesional = ServicioFactory::crearProfesionalServicio()->buscarProfesional($usuario, $id_profesional);
    if ($profesional === null) {
        $mensaje_error = 'El profesional no existe.';
    } else {
        $disponibilidades = ServicioFactory::crearDisponibilidadServicio()->listarDisponibilidades($usuario, $id_profesional);
    }
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('disponibilidad_ver.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Disponibilidad</title>
</head>
<body>
    <p><a href="profesionales.php">&larr; Profesionales</a></p>
    <h1>Disponibilidad<?= $profesional !== null ? ' de ' . h($profesional->getNombreCompleto()) : '' ?></h1>

    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <?php if ($profesional !== null) { ?>
        <?php if (count($disponibilidades) === 0) { ?>
            <p>Este profesional todavía no cargó su disponibilidad.</p>
        <?php } else { ?>
            <table>
                <tr><th>Día</th><th>Horario</th><th>Duración del turno</th><th>Turnos posibles</th></tr>
                <?php foreach ($disponibilidades as $d) { ?>
                    <tr>
                        <td><?= h($d->getNombreDia()) ?></td>
                        <td><?= h($d->getHora_inicio()) ?> a <?= h($d->getHora_fin()) ?></td>
                        <td><?= h($d->getDuracion_turno()) ?> min</td>
                        <td><?= h(implode(', ', $d->generarHorarios())) ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } ?>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>