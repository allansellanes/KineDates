<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Rol;

//Reprogramar un turno: ?id=<turno>. Se elige una fecha (GET) y una hora libre (POST).
if (!$usuario->tienePermiso(Permiso::REPROGRAMAR_TURNO)) {
    redirigir('../menu.php');
}

$id_turno = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$volver_pedido = $_GET['volver'] ?? $_POST['volver'] ?? '';
$volver = in_array($volver_pedido, array('turnos.php', 'agenda.php'), true) ? $volver_pedido : ($usuario->getRol() === Rol::PROFESIONAL ? 'agenda.php' : 'turnos.php');
$fecha = trim($_GET['fecha'] ?? $_POST['fecha'] ?? '');
$turno = null;
$horarios = array();

try {
    $servicio = ServicioFactory::crearTurnoServicio();
    $turno = $servicio->buscarTurno($usuario, $id_turno);

    if ($turno === null) {
        $mensaje_error = 'El turno no existe.';
    } else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                verificar_csrf();
                $servicio->reprogramarTurno($usuario, $id_turno, $fecha, trim($_POST['hora'] ?? ''));
                redirigir($volver, 'Turno reprogramado.');
            } catch (ValidacionException $e) {
                $mensaje_error = $e->getMessage();
            }
        }

        if ($fecha !== '') {
            try {
                //Las horas libres las consulta el paciente (permiso de reservar); el profesional las calcula igual desde el servicio con el mismo criterio
                $horarios = $servicio->horariosLibresParaReprogramar($usuario, $turno->getId_profesional(), $fecha);
            } catch (ValidacionException $e) {
                $mensaje_error = $e->getMessage();
            }
        }
    }
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('reprogramar_turno.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Reprogramar turno</title>
</head>
<body>
    <p><a href="<?= h($volver) ?>">&larr; Volver</a></p>
    <h1>Reprogramar turno</h1>

    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <?php if ($turno !== null) { ?>
        <p>Turno actual: <?= h($turno->getFecha()) ?> <?= h($turno->getHora_inicio()) ?> (<?= h($turno->getNombreEstado()) ?>)</p>

        <form method="get" action="reprogramar_turno.php">
            <input type="hidden" name="id" value="<?= h($id_turno) ?>">
            <input type="hidden" name="volver" value="<?= h($volver) ?>">
            <p><label>Nueva fecha: <input type="date" name="fecha" value="<?= h($fecha) ?>" min="<?= h(date('Y-m-d')) ?>" required></label></p>
            <p><button type="submit">Ver horarios</button></p>
        </form>

        <?php if ($fecha !== '') { ?>
            <?php if (count($horarios) === 0) { ?>
                <p>No hay horarios libres ese día.</p>
            <?php } else { ?>
                <form method="post" action="reprogramar_turno.php">
                    <?= campo_csrf() ?>
                    <input type="hidden" name="id" value="<?= h($id_turno) ?>">
                    <input type="hidden" name="volver" value="<?= h($volver) ?>">
                    <input type="hidden" name="fecha" value="<?= h($fecha) ?>">
                    <p>
                        <label>Nueva hora:
                            <select name="hora" required>
                                <?php foreach ($horarios as $hora) { ?><option value="<?= h($hora) ?>"><?= h($hora) ?></option><?php } ?>
                            </select>
                        </label>
                    </p>
                    <p><button type="submit">Reprogramar</button></p>
                </form>
            <?php } ?>
        <?php } ?>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>