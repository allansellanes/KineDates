<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Solo el administrador gestiona profesionales
if (!$usuario->tienePermiso(Permiso::GESTIONAR_PROFESIONALES)) {
    redirigir('../menu.php');
}

$profesionales = array();
$especialidades_activas = array();

//Valores del formulario (form_id = 0 es un alta; con id es una modificacion)
$form_id = 0;
$form_nombre = '';
$form_apellido = '';
$form_correo = '';
$form_telefono = '';
$form_matricula = '';
$form_descripcion = '';
$form_especialidades = array(); //ids marcados

try {
    $servicio = ServicioFactory::crearProfesionalServicio();
    $servicio_especialidades = ServicioFactory::crearEspecialidadServicio();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $accion = $_POST['accion'] ?? '';
            $form_id = (int)($_POST['id'] ?? 0);
            $form_nombre = trim($_POST['nombre'] ?? '');
            $form_apellido = trim($_POST['apellido'] ?? '');
            $form_correo = trim($_POST['correo'] ?? '');
            $form_telefono = trim($_POST['telefono'] ?? '');
            $form_matricula = trim($_POST['matricula'] ?? '');
            $form_descripcion = trim($_POST['descripcion'] ?? '');
            //Si lo que llega no es una lista (formulario manipulado) se toma como vacia
            $marcadas = $_POST['especialidades'] ?? array();
            $form_especialidades = is_array($marcadas) ? array_map('intval', $marcadas) : array();
            $contrasena = $_POST['contrasena'] ?? '';

            if ($accion === 'crear') {
                $servicio->registrarProfesional($usuario, $form_nombre, $form_apellido, $form_correo, $contrasena, $form_telefono, $form_matricula, $form_descripcion, $form_especialidades);
                redirigir('profesionales_admin.php', 'Profesional registrado.');
            } elseif ($accion === 'modificar') {
                $servicio->modificarProfesional($usuario, $form_id, $form_matricula, $form_descripcion, $form_especialidades);
                redirigir('profesionales_admin.php', 'Profesional modificado.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    } elseif (isset($_GET['editar'])) {
        //Se carga el profesional en el formulario para modificarlo
        $editando = $servicio->buscarProfesional($usuario, (int)$_GET['editar']);
        if ($editando !== null) {
            $form_id = $editando->getId_usuario();
            $form_nombre = $editando->getNombre();
            $form_apellido = $editando->getApellido();
            $form_matricula = $editando->getMatricula();
            $form_descripcion = (string)$editando->getDescripcion();
            foreach ($editando->getEspecialidades() as $e) {
                $form_especialidades[] = $e->getId_especialidad();
            }
        }
    }

    $profesionales = $servicio->listarProfesionales($usuario);
    foreach ($servicio_especialidades->listarEspecialidades($usuario) as $e) {
        if ($e->estaActiva()) {
            $especialidades_activas[] = $e;
        }
    }
} catch (Exception $e) {
    error_log('profesionales_admin.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}

$modificando = $form_id > 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Profesionales</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Gestionar profesionales</h1>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <h2><?= $modificando ? 'Modificar profesional: ' . h($form_nombre . ' ' . $form_apellido) : 'Nuevo profesional' ?></h2>
    <?php if ($modificando) { ?>
        <p>Los datos personales (nombre, correo, teléfono) los modifica el propio profesional desde su perfil.</p>
    <?php } ?>

    <form method="post" action="profesionales_admin.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="<?= $modificando ? 'modificar' : 'crear' ?>">
        <input type="hidden" name="id" value="<?= h($form_id) ?>">

        <?php if (!$modificando) { ?>
            <p><label>Nombre:<br><input type="text" name="nombre" maxlength="50" value="<?= h($form_nombre) ?>" required></label></p>
            <p><label>Apellido:<br><input type="text" name="apellido" maxlength="50" value="<?= h($form_apellido) ?>" required></label></p>
            <p><label>Correo electrónico:<br><input type="email" name="correo" maxlength="100" value="<?= h($form_correo) ?>" required></label></p>
            <p><label>Teléfono:<br><input type="text" name="telefono" maxlength="20" value="<?= h($form_telefono) ?>" required></label></p>
            <p><label>Contraseña inicial (mínimo 8 caracteres):<br><input type="password" name="contrasena" required></label></p>
        <?php } ?>

        <p><label>Matrícula:<br><input type="text" name="matricula" maxlength="20" value="<?= h($form_matricula) ?>" required></label></p>
        <p>
            <label>Descripción (opcional):<br>
            <textarea name="descripcion" rows="3" cols="40" maxlength="500"><?= h($form_descripcion) ?></textarea></label>
        </p>

        <p>Especialidades (al menos una):</p>
        <?php if (count($especialidades_activas) === 0) { ?>
            <p>No hay especialidades activas. Primero creá una en <a href="especialidades_admin.php">Gestionar especialidades</a>.</p>
        <?php } ?>
        <?php foreach ($especialidades_activas as $e) { ?>
            <label>
                <input type="checkbox" name="especialidades[]" value="<?= h($e->getId_especialidad()) ?>"
                    <?= in_array($e->getId_especialidad(), $form_especialidades, true) ? 'checked' : '' ?>>
                <?= h($e->getNombre()) ?>
            </label><br>
        <?php } ?>

        <p>
            <button type="submit"><?= $modificando ? 'Guardar cambios' : 'Registrar profesional' ?></button>
            <?php if ($modificando) { ?><a href="profesionales_admin.php">Cancelar</a><?php } ?>
        </p>
    </form>

    <h2>Profesionales activos</h2>
    <p>Para activar o desactivar la cuenta de un profesional, usá <a href="usuarios.php">Gestionar usuarios</a>.</p>
    <?php if (count($profesionales) === 0) { ?>
        <p>Todavía no hay profesionales.</p>
    <?php } else { ?>
        <table>
            <tr><th>Nombre</th><th>Matrícula</th><th>Correo</th><th>Especialidades</th><th>Acciones</th></tr>
            <?php foreach ($profesionales as $p) { ?>
                <tr>
                    <td><?= h($p->getNombreCompleto()) ?></td>
                    <td><?= h($p->getMatricula()) ?></td>
                    <td><?= h($p->getCorreo()) ?></td>
                    <td>
                        <?php
                        $nombres = array();
                        foreach ($p->getEspecialidades() as $e) {
                            $nombres[] = $e->getNombre();
                        }
                        echo h(implode(', ', $nombres));
                        ?>
                    </td>
                    <td><a href="profesionales_admin.php?editar=<?= h($p->getId_usuario()) ?>">Editar</a></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>