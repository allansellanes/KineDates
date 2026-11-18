<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\EstadoTurno;
use KineDates\Logica\Modelos\Permiso;

//Historial de los turnos: cada alta, cambio de estado, cancelacion y reprogramacion. Cada rol ve los suyos (el administrador, todos).
if (!$usuario->tienePermiso(Permiso::CONSULTAR_HISTORIAL)) {
    redirigir('../menu.php');
}

$filas = array();
$etiquetas = array('creacion' => 'Reserva', 'cambio_estado' => 'Cambio de estado', 'cancelacion' => 'Cancelación', 'reprogramacion' => 'Reprogramación');

try {
    $filas = ServicioFactory::crearTurnoServicio()->listarHistorial($usuario);
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('historial.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Historial</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Historial de turnos</h1>

    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <?php if (count($filas) === 0) { ?>
        <p>Todavía no hay movimientos.</p>
    <?php } else { ?>
        <table>
            <tr><th>Cuándo</th><th>Acción</th><th>Detalle</th><th>Turno</th><th>Paciente</th><th>Profesional</th><th>Hecho por</th></tr>
            <?php foreach ($filas as $fila) { $r = $fila['registro']; ?>
                <tr>
                    <td><?= h($r->getFecha_registro()) ?></td>
                    <td><?= h($etiquetas[$r->getAccion()]) ?></td>
                    <td>
                        <?php if ($r->getId_estado_anterior() !== null) { ?>
                            <?= h(EstadoTurno::getNombre($r->getId_estado_anterior())) ?> &rarr; <?= h(EstadoTurno::getNombre($r->getId_estado_nuevo())) ?>
                        <?php } elseif ($r->getFecha_anterior() !== null) { ?>
                            Antes: <?= h($r->getFecha_anterior()) ?> <?= h($r->getHora_anterior()) ?>
                        <?php } else { ?>
                            Estado: <?= h(EstadoTurno::getNombre($r->getId_estado_nuevo())) ?>
                        <?php } ?>
                    </td>
                    <td><?= h($fila['fecha_turno']) ?> <?= h($fila['hora_turno']) ?></td>
                    <td><?= h($fila['paciente']) ?></td>
                    <td><?= h($fila['profesional']) ?></td>
                    <td><?= h($fila['usuario']) ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>