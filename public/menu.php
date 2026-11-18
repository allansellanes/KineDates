<?php
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Modelos\Permiso;

//Cada opcion del menu: permiso => array(texto, pantalla).
//El menu muestra solo las opciones para las que el usuario tiene permiso.
//La opcion pasa a ser un link recien cuando el archivo de la pantalla existe en public/.
$opciones = array(
    Permiso::GESTIONAR_USUARIOS       => array('Gestionar usuarios', 'views/usuarios.php'),
    Permiso::GESTIONAR_PROFESIONALES  => array('Gestionar profesionales', 'views/profesionales_admin.php'),
    Permiso::GESTIONAR_ESPECIALIDADES => array('Gestionar especialidades', 'views/especialidades_admin.php'),
    Permiso::CONSULTAR_PROFESIONALES  => array('Ver profesionales', 'views/profesionales.php'),
    Permiso::CONSULTAR_ESPECIALIDADES => array('Ver especialidades', 'views/especialidades.php'),
    Permiso::GESTIONAR_DISPONIBILIDAD => array('Mi disponibilidad', 'views/disponibilidad.php'),
    Permiso::CONSULTAR_AGENDA         => array('Mi agenda', 'views/agenda.php'),
    Permiso::RESERVAR_TURNO           => array('Reservar turno', 'views/reservar_turno.php'),
    Permiso::CONSULTAR_TURNOS         => array('Ver turnos', 'views/turnos.php'),
    Permiso::CONSULTAR_HISTORIAL      => array('Historial', 'views/historial.php')
);

try {
    $auth = ServicioFactory::crearAutenticacionServicio();
    $usuario = $auth->obtenerUsuarioActual();

    //Pantalla protegida: sin sesion no se puede entrar
    if ($usuario === null) {
        header('Location: login.php');
        exit;
    }
} catch (Exception $e) {
    error_log('menu.php: ' . $e->getMessage());
    die('Ocurrió un error inesperado. Intentá de nuevo más tarde.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/estilo.css">
    <title>KineDates - Menú</title>
</head>
<body>
    <h1>Hola, <?= htmlspecialchars($usuario->getNombreCompleto()) ?></h1>
    <p>Rol: <?= htmlspecialchars($usuario->getRol()) ?></p>

    <h2>Menú</h2>
    <ul>
        <?php foreach ($opciones as $permiso => $opcion) { ?>
            <?php if ($usuario->tienePermiso($permiso)) { ?>
                <li>
                    <?php if (file_exists(__DIR__ . '/' . $opcion[1])) { ?>
                        <a href="<?= htmlspecialchars($opcion[1]) ?>"><?= htmlspecialchars($opcion[0]) ?></a>
                    <?php } else { ?>
                        <?= htmlspecialchars($opcion[0]) ?> (pendiente)
                    <?php } ?>
                </li>
            <?php } ?>
        <?php } ?>
        <li><a href="views/perfil.php">Mi perfil</a></li>
    </ul>

    <form method="post" action="logout.php">
        <button type="submit">Cerrar sesión</button>
    </form>
    <?php require __DIR__ . '/views/private_views/pie.php'; ?>
</body>
</html>