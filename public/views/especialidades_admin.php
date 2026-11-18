<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Solo el administrador gestiona especialidades
if (!$usuario->tienePermiso(Permiso::GESTIONAR_ESPECIALIDADES)) {
    redirigir('../menu.php');
}

$especialidades = array();
//Valores del formulario (vacio = alta; con id = modificacion)
$form_id = 0;
$form_nombre = '';
$form_descripcion = '';

try {
    $servicio = ServicioFactory::crearEspecialidadServicio();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $accion = $_POST['accion'] ?? '';
            $form_id = (int)($_POST['id'] ?? 0);
            $form_nombre = trim($_POST['nombre'] ?? '');
            $form_descripcion = trim($_POST['descripcion'] ?? '');

            if ($accion === 'crear') {
                $servicio->registrarEspecialidad($usuario, $form_nombre, $form_descripcion);
                redirigir('especialidades_admin.php', 'Especialidad creada.');
            } elseif ($accion === 'modificar') {
                $servicio->modificarEspecialidad($usuario, $form_id, $form_nombre, $form_descripcion);
                redirigir('especialidades_admin.php', 'Especialidad modificada.');
            } elseif ($accion === 'activar') {
                $servicio->activarEspecialidad($usuario, $form_id);
                redirigir('especialidades_admin.php', 'Especialidad activada.');
            } elseif ($accion === 'desactivar') {
                $servicio->desactivarEspecialidad($usuario, $form_id);
                redirigir('especialidades_admin.php', 'Especialidad desactivada.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    } elseif (isset($_GET['editar'])) {
        //Se carga la especialidad en el formulario para modificarla
        $editando = $servicio->buscarEspecialidad($usuario, (int)$_GET['editar']);
        if ($editando !== null) {
            $form_id = $editando->getId_especialidad();
            $form_nombre = $editando->getNombre();
            $form_descripcion = (string)$editando->getDescripcion();
        }
    }

    $especialidades = $servicio->listarEspecialidades($usuario);
} catch (Exception $e) {
    error_log('especialidades_admin.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Especialidades</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Gestionar especialidades</h1>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <h2><?= $form_id > 0 ? 'Modificar especialidad' : 'Nueva especialidad' ?></h2>
    <form method="post" action="especialidades_admin.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="<?= $form_id > 0 ? 'modificar' : 'crear' ?>">
        <input type="hidden" name="id" value="<?= h($form_id) ?>">
        <p>
            <label>Nombre:<br>
            <input type="text" name="nombre" maxlength="50" value="<?= h($form_nombre) ?>" required></label>
        </p>
        <p>
            <label>Descripción (opcional):<br>
            <textarea name="descripcion" rows="3" cols="40" maxlength="500"><?= h($form_descripcion) ?></textarea></label>
        </p>
        <p>
            <button type="submit"><?= $form_id > 0 ? 'Guardar cambios' : 'Crear' ?></button>
            <?php if ($form_id > 0) { ?><a href="especialidades_admin.php">Cancelar</a><?php } ?>
        </p>
    </form>

    <h2>Listado</h2>
    <?php if (count($especialidades) === 0) { ?>
        <p>Todavía no hay especialidades.</p>
    <?php } else { ?>
        <table>
            <tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th>Acciones</th></tr>
            <?php foreach ($especialidades as $e) { ?>
                <tr>
                    <td><?= h($e->getNombre()) ?></td>
                    <td><?= h($e->getDescripcion()) ?></td>
                    <td><?= $e->estaActiva() ? 'Activa' : 'Desactivada' ?></td>
                    <td>
                        <a href="especialidades_admin.php?editar=<?= h($e->getId_especialidad()) ?>">Editar</a>
                        <form method="post" action="especialidades_admin.php" style="display:inline">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= h($e->getId_especialidad()) ?>">
                            <input type="hidden" name="accion" value="<?= $e->estaActiva() ? 'desactivar' : 'activar' ?>">
                            <button type="submit"><?= $e->estaActiva() ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>