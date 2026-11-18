<?php
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;

//Valores del formulario (si hay un error se vuelven a mostrar, menos las contraseñas)
$nombre = '';
$apellido = '';
$correo = '';
$telefono = '';
$mensaje_error = '';

try {
    $auth = ServicioFactory::crearAutenticacionServicio();

    //Si ya tiene la sesion abierta no tiene sentido registrarse otra vez
    if ($auth->obtenerUsuarioActual() !== null) {
        header('Location: menu.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $correo = trim($_POST['correo'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $contrasena = $_POST['contrasena'] ?? '';
        $repetir_contrasena = $_POST['repetir_contrasena'] ?? '';

        //Esta validacion es de la pantalla: el servicio no conoce el segundo campo
        if ($contrasena !== $repetir_contrasena) {
            throw new ValidacionException('Las contraseñas no coinciden.');
        }

        $auth->registrarPaciente($nombre, $apellido, $correo, $contrasena, $telefono);

        //Registro correcto: mandamos al login con un aviso
        header('Location: login.php?registrado=1');
        exit;
    }
} catch (ValidacionException $e) {
    //Errores de datos: el mensaje se le puede mostrar al usuario
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    //Errores inesperados (base de datos, etc.): se guardan en el log y al usuario se le muestra algo generico
    error_log('registro.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/estilo.css">
    <title>KineDates - Registro</title>
</head>
<body class="centrado">
    <h1>Crear cuenta</h1>

    <?php if ($mensaje_error !== '') { ?>
        <p class="mensaje error"><?= htmlspecialchars($mensaje_error) ?></p>
    <?php } ?>

    <form method="post" action="registro.php">
        <p>
            <label>Nombre:<br>
            <input type="text" name="nombre" maxlength="50" value="<?= htmlspecialchars($nombre) ?>" required></label>
        </p>
        <p>
            <label>Apellido:<br>
            <input type="text" name="apellido" maxlength="50" value="<?= htmlspecialchars($apellido) ?>" required></label>
        </p>
        <p>
            <label>Correo electrónico:<br>
            <input type="email" name="correo" maxlength="100" value="<?= htmlspecialchars($correo) ?>" required></label>
        </p>
        <p>
            <label>Teléfono:<br>
            <input type="text" name="telefono" maxlength="20" value="<?= htmlspecialchars($telefono) ?>" required></label>
        </p>
        <p>
            <label>Contraseña (mínimo 8 caracteres):<br>
            <input type="password" name="contrasena" required></label>
        </p>
        <p>
            <label>Repetir contraseña:<br>
            <input type="password" name="repetir_contrasena" required></label>
        </p>
        <p>
            <button type="submit">Registrarme</button>
        </p>
    </form>

    <p>¿Ya tenés cuenta? <a href="login.php">Iniciar sesión</a></p>
    <?php require __DIR__ . '/views/private_views/pie.php'; ?>
</body>
</html>