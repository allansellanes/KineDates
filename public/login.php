<?php
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;

$correo = '';
$mensaje_error = '';
$mensaje_ok = '';

//Viene de registro.php cuando la cuenta se creo bien
if (isset($_GET['registrado'])) {
    $mensaje_ok = 'Cuenta creada correctamente. Ya podés iniciar sesión.';
}

try {
    $auth = ServicioFactory::crearAutenticacionServicio();

    //Si ya tiene la sesion abierta lo mandamos al menu
    if ($auth->obtenerUsuarioActual() !== null) {
        header('Location: menu.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $correo = trim($_POST['correo'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';

        $usuario = $auth->iniciarSesion($correo, $contrasena);

        if ($usuario === null) {
            //No se dice si fallo el correo, la contraseña o si la cuenta esta inactiva
            $mensaje_ok = '';
            $mensaje_error = 'Correo o contraseña incorrectos.';
        } else {
            header('Location: menu.php');
            exit;
        }
    }
} catch (ValidacionException $e) {
    $mensaje_ok = '';
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('login.php: ' . $e->getMessage());
    $mensaje_ok = '';
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/estilo.css">
    <title>KineDates - Iniciar sesión</title>
</head>
<body class="centrado">
    <h1>Iniciar sesión</h1>

    <?php if ($mensaje_ok !== '') { ?>
        <p class="mensaje ok"><?= htmlspecialchars($mensaje_ok) ?></p>
    <?php } ?>

    <?php if ($mensaje_error !== '') { ?>
        <p class="mensaje error"><?= htmlspecialchars($mensaje_error) ?></p>
    <?php } ?>

    <form method="post" action="login.php">
        <p>
            <label>Correo electrónico:<br>
            <input type="email" name="correo" value="<?= htmlspecialchars($correo) ?>" required></label>
        </p>
        <p>
            <label>Contraseña:<br>
            <input type="password" name="contrasena" required></label>
        </p>
        <p>
            <button type="submit">Entrar</button>
        </p>
    </form>

    <p>¿No tenés cuenta? <a href="registro.php">Registrarme</a></p>
    <?php require __DIR__ . '/views/private_views/pie.php'; ?>
</body>
</html>