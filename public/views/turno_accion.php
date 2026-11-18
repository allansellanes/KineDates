<?php
require_once __DIR__ . '/private_views/requiere_login.php';

use KineDates\Factory\ServicioFactory;
use KineDates\Logica\Excepciones\ValidacionException;

//Recibe por POST las acciones de las tablas de turnos (cancelar, confirmar, realizado, ausente) y vuelve a la pantalla de origen
$volver = in_array($_POST['volver'] ?? '', array('turnos.php', 'agenda.php'), true) ? $_POST['volver'] : '../menu.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir($volver);
}

try {
    verificar_csrf();
    $servicio = ServicioFactory::crearTurnoServicio();
    $id = (int)($_POST['id'] ?? 0);

    switch ($_POST['accion'] ?? '') {
        case 'cancelar':
            $servicio->cancelarTurno($usuario, $id);
            redirigir($volver, 'Turno cancelado.');
        case 'confirmar':
            $servicio->confirmarTurno($usuario, $id);
            redirigir($volver, 'Turno confirmado.');
        case 'realizado':
            $servicio->marcarRealizado($usuario, $id);
            redirigir($volver, 'Turno marcado como realizado.');
        case 'ausente':
            $servicio->marcarAusente($usuario, $id);
            redirigir($volver, 'Turno marcado como ausente.');
        default:
            throw new ValidacionException('La acción indicada no es válida.');
    }
} catch (ValidacionException $e) {
    redirigir_error($volver, $e->getMessage());
} catch (Exception $e) {
    error_log('turno_accion.php: ' . $e->getMessage());
    redirigir_error($volver, 'Ocurrió un error inesperado. Intentá de nuevo más tarde.');
}