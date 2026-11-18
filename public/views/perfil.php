<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;

//Perfil del usuario logueado (cualquier rol): datos, contraseña y telefonos
$form_nombre = $usuario->getNombre();
$form_apellido = $usuario->getApellido();
$form_correo = $usuario->getCorreo();

try {
    $servicio = ServicioFactory::crearUsuarioServicio();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $accion = $_POST['accion'] ?? '';
            $id = $usuario->getId_usuario();

            if ($accion === 'datos') {
                $form_nombre = trim($_POST['nombre'] ?? '');
                $form_apellido = trim($_POST['apellido'] ?? '');
                $form_correo = trim($_POST['correo'] ?? '');
                $servicio->modificarDatos($usuario, $id, $form_nombre, $form_apellido, $form_correo);
                redirigir('perfil.php', 'Datos actualizados.');
            } elseif ($accion === 'contrasena') {
                if (($_POST['contrasena_nueva'] ?? '') !== ($_POST['contrasena_repetir'] ?? '')) {
                    throw new ValidacionException('Las contraseñas nuevas no coinciden.');
                }
                $servicio->cambiarContrasena($usuario, $_POST['contrasena_actual'] ?? '', $_POST['contrasena_nueva'] ?? '');
                redirigir('perfil.php', 'Contraseña actualizada.');
            } elseif ($accion === 'agregar_telefono') {
                $servicio->agregarTelefono($usuario, $id, trim($_POST['numero'] ?? ''));
                redirigir('perfil.php', 'Teléfono agregado.');
            } elseif ($accion === 'quitar_telefono') {
                $servicio->quitarTelefono($usuario, $id, $_POST['numero'] ?? '');
                redirigir('perfil.php', 'Teléfono eliminado.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    }
} catch (Exception $e) {
    error_log('perfil.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Mi perfil</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Mi perfil</h1>
    <p>Rol: <?= h($usuario->getRol()) ?></p>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <h2>Mis datos</h2>
    <form method="post" action="perfil.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="datos">
        <p><label>Nombre:<br><input type="text" name="nombre" maxlength="50" value="<?= h($form_nombre) ?>" required></label></p>
        <p><label>Apellido:<br><input type="text" name="apellido" maxlength="50" value="<?= h($form_apellido) ?>" required></label></p>
        <p><label>Correo electrónico:<br><input type="email" name="correo" maxlength="100" value="<?= h($form_correo) ?>" required></label></p>
        <p><button type="submit">Guardar datos</button></p>
    </form>

    <h2>Mis teléfonos</h2>
    <ul>
        <?php foreach ($usuario->getTelefonos() as $t) { ?>
            <li>
                <?= h($t->getNumero()) ?>
                <form method="post" action="perfil.php" style="display:inline">
                    <?= campo_csrf() ?>
                    <input type="hidden" name="accion" value="quitar_telefono">
                    <input type="hidden" name="numero" value="<?= h($t->getNumero()) ?>">
                    <button type="submit">Quitar</button>
                </form>
            </li>
        <?php } ?>
    </ul>
    <form method="post" action="perfil.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="agregar_telefono">
        <label>Agregar teléfono: <input type="text" name="numero" maxlength="20" required></label>
        <button type="submit">Agregar</button>
    </form>

    <h2>Cambiar contraseña</h2>
    <form method="post" action="perfil.php">
        <?= campo_csrf() ?>
        <input type="hidden" name="accion" value="contrasena">
        <p><label>Contraseña actual:<br><input type="password" name="contrasena_actual" required></label></p>
        <p><label>Contraseña nueva (mínimo 8 caracteres):<br><input type="password" name="contrasena_nueva" required></label></p>
        <p><label>Repetir contraseña nueva:<br><input type="password" name="contrasena_repetir" required></label></p>
        <p><button type="submit">Cambiar contraseña</button></p>
    </form>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>