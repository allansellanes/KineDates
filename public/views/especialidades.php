<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Consulta de especialidades activas (paciente)
if (!$usuario->tienePermiso(Permiso::CONSULTAR_ESPECIALIDADES)) {
    redirigir('../menu.php');
}

$especialidades = array();

try {
    $especialidades = ServicioFactory::crearEspecialidadServicio()->listarEspecialidades($usuario);
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('especialidades.php: ' . $e->getMessage());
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
    <h1>Especialidades</h1>

    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <?php if (count($especialidades) === 0) { ?>
        <p>No hay especialidades disponibles.</p>
    <?php } else { ?>
        <ul>
            <?php foreach ($especialidades as $e) { ?>
                <li>
                    <strong><?= h($e->getNombre()) ?></strong>
                    <?php if ($e->getDescripcion() !== null) { ?> - <?= h($e->getDescripcion()) ?><?php } ?>
                    <?php if ($usuario->tienePermiso(Permiso::CONSULTAR_PROFESIONALES)) { ?>
                        <a href="profesionales.php?especialidad=<?= h($e->getId_especialidad()) ?>">Ver profesionales</a>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>