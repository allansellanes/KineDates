<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;
use KineDates\Logica\Modelos\Permiso;

//Consulta de profesionales activos (paciente), con filtro por especialidad
if (!$usuario->tienePermiso(Permiso::CONSULTAR_PROFESIONALES)) {
    redirigir('../menu.php');
}

$profesionales = array();
$especialidades = array();
$filtro = isset($_GET['especialidad']) ? (int)$_GET['especialidad'] : 0;

try {
    $especialidades = ServicioFactory::crearEspecialidadServicio()->listarEspecialidades($usuario);
    $profesionales = ServicioFactory::crearProfesionalServicio()->listarProfesionales($usuario, $filtro > 0 ? $filtro : null);
} catch (ValidacionException $e) {
    $mensaje_error = $e->getMessage();
} catch (Exception $e) {
    error_log('profesionales.php: ' . $e->getMessage());
    $mensaje_error = 'Ocurrió un error inesperado. Intentá de nuevo más tarde.';
}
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
    <h1>Profesionales</h1>

    <?php if ($mensaje_error !== '') { ?><p class="mensaje error"><?= h($mensaje_error) ?></p><?php } ?>

    <form method="get" action="profesionales.php">
        <label>Filtrar por especialidad:
            <select name="especialidad">
                <option value="0">Todas</option>
                <?php foreach ($especialidades as $e) { ?>
                    <option value="<?= h($e->getId_especialidad()) ?>" <?= $filtro === $e->getId_especialidad() ? 'selected' : '' ?>>
                        <?= h($e->getNombre()) ?>
                    </option>
                <?php } ?>
            </select>
        </label>
        <button type="submit">Filtrar</button>
    </form>

    <?php if (count($profesionales) === 0) { ?>
        <p>No hay profesionales para mostrar.</p>
    <?php } else { ?>
        <ul>
            <?php foreach ($profesionales as $p) { ?>
                <li>
                    <strong><?= h($p->getNombreCompleto()) ?></strong> (matrícula <?= h($p->getMatricula()) ?>)<br>
                    Especialidades:
                    <?php
                    $nombres = array();
                    foreach ($p->getEspecialidades() as $e) {
                        $nombres[] = $e->getNombre();
                    }
                    echo h(implode(', ', $nombres));
                    ?><br>
                    <?php if ($p->getDescripcion() !== null) { ?><?= h($p->getDescripcion()) ?><br><?php } ?>
                    <?php if ($usuario->tienePermiso(Permiso::CONSULTAR_DISPONIBILIDAD)) { ?>
                        <a href="disponibilidad_ver.php?id=<?= h($p->getId_usuario()) ?>">Ver disponibilidad</a>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    <?php require __DIR__ . '/private_views/pie.php'; ?>
</body>
</html>