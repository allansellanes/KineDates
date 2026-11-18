
<?php
require_once __DIR__ . '/private_views/requiere_login.php';
 
use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;
 
//Disponibilidad horaria del propio profesional.
//Se ve como una semana (un renglon por dia). Se puede agregar el mismo horario a varios dias a la vez.
if (!$usuario->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD)) {
    redirigir('../menu.php');
}
 
$dias = array(1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo');
$duraciones = array(15, 20, 30, 40, 45, 60, 90);
$por_dia = array(1 => array(), 2 => array(), 3 => array(), 4 => array(), 5 => array(), 6 => array(), 7 => array());
 
//Valores del formulario (form_id = 0 es un alta; con id es una modificacion)
$form_id = 0;
$form_dias = array();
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
            $form_dias = array_map('intval', (array)($_POST['dias'] ?? array()));
            $form_dia = (int)($_POST['dia_semana'] ?? 1);
            $form_inicio = trim($_POST['hora_inicio'] ?? '');
            $form_fin = trim($_POST['hora_fin'] ?? '');
            $form_duracion = (int)($_POST['duracion_turno'] ?? 0);
 
            if ($accion === 'crear') {
                $cantidad = $servicio->registrarDisponibilidades($usuario, $form_dias, $form_inicio, $form_fin, $form_duracion);
                redirigir('disponibilidad.php', $cantidad === 1 ? 'Horario agregado.' : 'Horario agregado en ' . $cantidad . ' días.');
            } elseif ($accion === 'modificar') {
                $servicio->modificarDisponibilidad($usuario, $form_id, $form_dia, $form_inicio, $form_fin, $form_duracion);
                redirigir('disponibilidad.php', 'Horario modificado.');
            } elseif ($accion === 'eliminar') {
                $servicio->eliminarDisponibilidad($usuario, $form_id);
                redirigir('disponibilidad.php', 'Horario eliminado.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    }
 
    foreach ($servicio->listarDisponibilidades($usuario, $usuario->getId_usuario()) as $d) {
        $por_dia[$d->getDia_semana()][] = $d;
    }
 
    //Para modificar se carga el bloque elegido en el formulario
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['editar'])) {
        foreach ($por_dia as $bloques) {
            foreach ($bloques as $d) {
                if ($d->getId_disponibilidad() === (int)$_GET['editar']) {
                    $form_id = $d->getId_disponibilidad();
                    $form_dia = $d->getDia_semana();
                    $form_inicio = $d->getHora_inicio();
                    $form_fin = $d->getHora_fin();
                    $form_duracion = $d->getDuracion_turno();
                }
            }
        }
    }
} catch (Exception $e) {
    error_log('disponibilidad.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
 
$modificando = $form_id > 0;
if (!in_array($form_duracion, $duraciones, true) && $form_duracion > 0) {
    $duraciones[] = $form_duracion;
    sort($duraciones);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Mi disponibilidad</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Mi disponibilidad</h1>
 
    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>
 
    <h2>Mi semana</h2>
    <table>
        <tr><th>Día</th><th>Horario de atención</th></tr>
        <?php foreach ($dias as $numero => $nombre_dia) { ?>
            <tr>
                <td><?= h($nombre_dia) ?></td>
                <td>
                    <?php if (count($por_dia[$numero]) === 0) { ?>
                        No atiende
                    <?php } ?>
                    <?php foreach ($por_dia[$numero] as $d) { ?>
                        <div>
                            <strong><?= h($d->getHora_inicio()) ?> a <?= h($d->getHora_fin()) ?></strong>
                            &middot; turnos de <?= h($d->getDuracion_turno()) ?> min (<?= h(count($d->generarHorarios())) ?> turnos)
                            <a href="disponibilidad.php?editar=<?= h($d->getId_disponibilidad()) ?>">Editar</a>
                            <form method="post" action="disponibilidad.php" style="display:inline"
                                  onsubmit="return confirm('¿Eliminar este horario?');">
                                <?= campo_csrf() ?>
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= h($d->getId_disponibilidad()) ?>">
                                <button type="submit">Eliminar</button>
                            </form>
                        </div>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
 
    <h2><?= $modificando ? 'Modificar horario' : 'Agregar horario' ?></h2>
    <form method="post" action="disponibilidad.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="<?= $modificando ? 'modificar' : 'crear' ?>">
        <input type="hidden" name="id" value="<?= h($form_id) ?>">
 
        <?php if ($modificando) { ?>
            <p>
                <label>Día:
                    <select name="dia_semana">
                        <?php foreach ($dias as $numero => $nombre_dia) { ?>
                            <option value="<?= $numero ?>" <?= $form_dia === $numero ? 'selected' : '' ?>><?= h($nombre_dia) ?></option>
                        <?php } ?>
                    </select>
                </label>
            </p>
        <?php } else { ?>
            <fieldset>
                <legend>Días en los que atendés con este horario</legend>
                <?php foreach ($dias as $numero => $nombre_dia) { ?>
                    <label><input type="checkbox" name="dias[]" value="<?= $numero ?>" <?= in_array($numero, $form_dias, true) ? 'checked' : '' ?>> <?= h($nombre_dia) ?></label>
                <?php } ?>
            </fieldset>
        <?php } ?>
 
        <p><label>Desde: <input type="time" name="hora_inicio" value="<?= h($form_inicio) ?>" required></label></p>
        <p><label>Hasta: <input type="time" name="hora_fin" value="<?= h($form_fin) ?>" required></label></p>
        <p>
            <label>Duración de cada turno:
                <select name="duracion_turno">
                    <?php foreach ($duraciones as $minutos) { ?>
                        <option value="<?= $minutos ?>" <?= $form_duracion === $minutos ? 'selected' : '' ?>><?= $minutos ?> minutos</option>
                    <?php } ?>
                </select>
            </label>
        </p>
        <p>
            <button type="submit"><?= $modificando ? 'Guardar cambios' : 'Agregar' ?></button>
            <?php if ($modificando) { ?><a href="disponibilidad.php">Cancelar</a><?php } ?>
        </p>
    </form>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>