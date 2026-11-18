<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Administracion de cuentas: listado y activar / desactivar (solo administrador)
if (!$usuario->tienePermiso(Permiso::GESTIONAR_USUARIOS)) {
    redirigir('../menu.php');
}

$usuarios = array();

try {
    $servicio = ServicioFactory::crearUsuarioServicio();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            verificar_csrf();
            $accion = $_POST['accion'] ?? '';
            $id = (int)($_POST['id'] ?? 0);

            if ($accion === 'activar') {
                $servicio->activarUsuario($usuario, $id);
                redirigir('usuarios.php', 'Cuenta activada.');
            } elseif ($accion === 'desactivar') {
                $servicio->desactivarUsuario($usuario, $id);
                redirigir('usuarios.php', 'Cuenta desactivada.');
            }
        } catch (ValidacionException $e) {
            $mensaje_error = $e->getMessage();
        }
    }

    $usuarios = $servicio->listarUsuarios($usuario);
} catch (Exception $e) {
    error_log('usuarios.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../css/estilo.css">
    <title>KineDates - Usuarios</title>
</head>
<body>
    <p><a href="../menu.php">&larr; Menú</a></p>
    <h1>Gestionar usuarios</h1>

    <?php if ($mensaje_ok !== '') { ?><p class="mensaje ok"><?= h($mensaje_ok) ?></p><?php } ?>
    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <table>
        <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr>
        <?php foreach ($usuarios as $u) { ?>
            <tr>
                <td><?= h($u->getNombreCompleto()) ?></td>
                <td><?= h($u->getCorreo()) ?></td>
                <td><?= h($u->getRol()) ?></td>
                <td><?= $u->estaActivo() ? 'Activa' : 'Desactivada' ?></td>
                <td>
                    <?php if ($u->getId_usuario() === $usuario->getId_usuario()) { ?>
                        (tu cuenta)
                    <?php } else { ?>
                        <form method="post" action="usuarios.php">
                            <?= campo_csrf() ?>
                            <input type="hidden" name="id" value="<?= h($u->getId_usuario()) ?>">
                            <input type="hidden" name="accion" value="<?= $u->estaActivo() ? 'desactivar' : 'activar' ?>">
                            <button type="submit"><?= $u->estaActivo() ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
    </table>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>