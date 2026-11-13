<?php
require_once __DIR__ . '/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Disponibilidad horaria del propio profesional: alta, modificacion y baja de bloques
if (!$usuario->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD)) {
    redirigir('menu.php');
}

$dias = array(1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo');
$disponibilidades = array();

//Valores del formulario (form_id = 0 es un alta; con id es una modificacion)
$form_id = 0;
$form_dia = 1;
$form_inicio = '';
$form_fin = '';
$form_duracion = 30;

try {
    $servicio = ServicioFactory::crearDisponibilidadServicio();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $accion = $_POST['accion'] ?? '';
            $form_id = (int)($_POST['id'] ?? 0);
            $form_dia = (int)($_POST['dia_semana'] ?? 1);
            $form_inicio = trim($_POST['hora_inicio'] ?? '');
            $form_fin = trim($_POST['hora_fin'] ?? '');
            $form_duracion = (int)($_POST['duracion_turno'] ?? 0);

            if ($accion === 'crear') {
                $servicio->registrarDisponibilidad($usuario, $form_dia, $form_inicio, $form_fin, $form_duracion);
                redirigir('disponibilidad.php', 'Disponibilidad agregada.');
            } elseif ($accion === 'modificar') {
                $servicio->modificarDisponibilidad($usuario, $form_id, $form_dia, $form_inicio, $form_fin, $form_duracion);
                redirigir('disponibilidad.php', 'Disponibilidad modificada.');
            } elseif ($accion === 'eliminar') {
                $servicio->eliminarDisponibilidad($usuario, $form_id);
                redirigir('disponibilidad.php', 'Disponibilidad eliminada.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    }

    $disponibilidades = $servicio->listarDisponibilidades($usuario, $usuario->getId_usuario());

    //Para modificar se carga el bloque elegido en el formulario
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
        foreach ($disponibilidades as $d) {
            if ($d->getId_disponibilidad() === (int)$_GET['editar']) {
                $form_id = $d->getId_disponibilidad();
                $form_dia = $d->getDia_semana();
                $form_inicio = $d->getHora_inicio();
                $form_fin = $d->getHora_fin();
                $form_duracion = $d->getDuracion_turno();
            }
        }
    }
} catch (Exception $e) {
    error_log('disponibilidad.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}

$modificando = $form_id > 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>KineDates - Mi disponibilidad</title>
</head>
<body>
    <p><a href="menu.php">&larr; Menú</a></p>
    <h1>Mi disponibilidad</h1>

    <?php if ($mensaje_ok !== '') { ?><p><strong><?= h($mensaje_ok) ?></strong></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p><strong>Error:</strong> <?= h($mensaje_error) ?></p><?php } ?>

    <h2><?= $modificando ? 'Modificar horario' : 'Agregar horario' ?></h2>
    <form method="post" action="disponibilidad.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="<?= $modificando ? 'modificar' : 'crear' ?>">
        <input type="hidden" name="id" value="<?= h($form_id) ?>">
        <p>
            <label>Día:
                <select name="dia_semana">
                    <?php foreach ($dias as $numero => $nombre_dia) { ?>
                        <option value="<?= $numero ?>" <?= $form_dia === $numero ? 'selected' : '' ?>><?= h($nombre_dia) ?></option>
                    <?php } ?>
                </select>
            </label>
        </p>
        <p><label>Hora de inicio: <input type="time" name="hora_inicio" value="<?= h($form_inicio) ?>" required></label></p>
        <p><label>Hora de fin: <input type="time" name="hora_fin" value="<?= h($form_fin) ?>" required></label></p>
        <p><label>Duración de cada turno (minutos): <input type="number" name="duracion_turno" min="5" max="240" value="<?= h($form_duracion) ?>" required></label></p>
        <p>
            <button type="submit"><?= $modificando ? 'Guardar cambios' : 'Agregar' ?></button>
            <?php if ($modificando) { ?><a href="disponibilidad.php">Cancelar</a><?php } ?>
        </p>
    </form>

    <h2>Mis horarios</h2>
    <?php if (count($disponibilidades) === 0) { ?>
        <p>Todavía no cargaste horarios.</p>
    <?php } else { ?>
        <table border="1" cellpadding="5">
            <tr><th>Día</th><th>Horario</th><th>Duración</th><th>Turnos</th><th>Acciones</th></tr>
            <?php foreach ($disponibilidades as $d) { ?>
                <tr>
                    <td><?= h($d->getNombreDia()) ?></td>
                    <td><?= h($d->getHora_inicio()) ?> a <?= h($d->getHora_fin()) ?></td>
                    <td><?= h($d->getDuracion_turno()) ?> min</td>
                    <td><?= h(implode(', ', $d->generarHorarios())) ?></td>
                    <td>
                        <a href="disponibilidad.php?editar=<?= h($d->getId_disponibilidad()) ?>">Editar</a>
                        <form method="post" action="disponibilidad.php" style="display:inline"
                              onsubmit="return confirm('¿Eliminar este horario?');">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= h($d->getId_disponibilidad()) ?>">
                            <button type="submit">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
</body>
</html>