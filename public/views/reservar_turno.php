<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Reserva de turno en dos pasos: 1) se elige profesional y fecha (GET), 2) se elige hora, especialidad y motivo (POST)
if (!$usuario->tienePermiso(Permiso::RESERVAR_TURNO)) {
    redirigir('../menu.php');
}

$profesionales = array();
$profesional = null;
$horarios = array();
$id_profesional = (int)($_GET['profesional'] ?? $_POST['profesional'] ?? 0);
$fecha = trim($_GET['fecha'] ?? $_POST['fecha'] ?? '');
$form_hora = trim($_POST['hora'] ?? '');
$form_especialidad = (int)($_POST['especialidad'] ?? 0);
$form_motivo = trim($_POST['motivo'] ?? '');

try {
    $servicio = ServicioFactory::crearTurnoServicio();
    $servicio_profesionales = ServicioFactory::crearProfesionalServicio();
    $profesionales = $servicio_profesionales->listarProfesionales($usuario);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $servicio->reservarTurno($usuario, $id_profesional, $form_especialidad, $fecha, $form_hora, $form_motivo);
            redirigir('turnos.php', 'Turno reservado. Quedó pendiente de confirmación del profesional.');
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    }

    if ($id_profesional > 0) {
        $profesional = $servicio_profesionales->buscarProfesional($usuario, $id_profesional);
        if ($profesional === null) {
            $mensaje_error = 'El profesional no existe.';
        } elseif ($fecha !== '') {
            try {
                $horarios = $servicio->horariosLibres($usuario, $id_profesional, $fecha);
            } catch (ValidacionException $e) {
                $mensaje_error = $e->getMessage();
            }
        }
    }
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('reservar_turno.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Reservar turno</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Reservar turno</h1>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <h2>1. Profesional y fecha</h2>
    <form method="get" action="reservar_turno.php">
        <p>
            <label>Profesional:
                <select name="profesional" required>
                    <option value="">-- Elegí --</option>
                    <?php foreach ($profesionales as $p) { ?>
                        <option value="<?= h($p->getId_usuario()) ?>" <?= $id_profesional === $p->getId_usuario() ? 'selected' : '' ?>><?= h($p->getNombreCompleto()) ?></option>
                    <?php } ?>
                </select>
            </label>
        </p>
        <p><label>Fecha: <input type="date" name="fecha" value="<?= h($fecha) ?>" min="<?= h(date('Y-m-d')) ?>" required></label></p>
        <p><button type="submit">Ver horarios</button></p>
    </form>

    <?php if ($profesional !== null && $fecha !== '') { ?>
        <h2>2. Horario con <?= h($profesional->getNombreCompleto()) ?> el <?= h($fecha) ?></h2>
        <?php if (count($horarios) === 0) { ?>
            <p>No hay horarios libres ese día. Probá con otra fecha (podés ver los días de atención en <a href="disponibilidad_ver.php?id=<?= h($id_profesional) ?>">su disponibilidad</a>).</p>
        <?php } else { ?>
            <form method="post" action="reservar_turno.php">
                <?= campo_csrf() ?>
                <input type="hidden" name="profesional" value="<?= h($id_profesional) ?>">
                <input type="hidden" name="fecha" value="<?= h($fecha) ?>">
                <p>
                    <label>Hora:
                        <select name="hora" required>
                            <?php foreach ($horarios as $hora) { ?>
                                <option value="<?= h($hora) ?>" <?= $form_hora === $hora ? 'selected' : '' ?>><?= h($hora) ?></option>
                            <?php } ?>
                        </select>
                    </label>
                </p>
                <p>
                    <label>Especialidad:
                        <select name="especialidad" required>
                            <?php foreach ($profesional->getEspecialidades() as $e) { ?>
                                <?php if ($e->estaActiva()) { ?>
                                    <option value="<?= h($e->getId_especialidad()) ?>" <?= $form_especialidad === $e->getId_especialidad() ? 'selected' : '' ?>><?= h($e->getNombre()) ?></option>
                                <?php } ?>
                            <?php } ?>
                        </select>
                    </label>
                </p>
                <p><label>Motivo de consulta:<br><textarea name="motivo" rows="3" cols="40" maxlength="255" required><?= h($form_motivo) ?></textarea></label></p>
                <p><button type="submit">Reservar</button></p>
            </form>
        <?php } ?>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>