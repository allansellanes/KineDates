<?php
//Parte de pantalla (no se abre sola): la usan turnos.php y agenda.php.
//Variables que necesita: $filas (resultado de listarTurnos), $usuario, $volver (pantalla a la que volver tras una accion).
use KineDates\Logica\Modelos\EstadoTurno;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Modelos\Rol;

$es_profesional = $usuario->getRol() === Rol::PROFESIONAL;
$es_paciente = $usuario->getRol() === Rol::PACIENTE;

//Boton de una accion (formulario POST con token CSRF)
function boton_turno($id, $accion, $texto, $volver, $confirmar = '') {
    $js = $confirmar !== '' ? ' onsubmit="return confirm(\'' . h($confirmar) . '\');"' : '';
    return '<form method="post" action="turno_accion.php" style="display:inline"' . $js . '>'
        . campo_csrf()
        . '<input type="hidden" name="accion" value="' . h($accion) . '">'
        . '<input type="hidden" name="id" value="' . h($id) . '">'
        . '<input type="hidden" name="volver" value="' . h($volver) . '">'
        . '<button type="submit">' . h($texto) . '</button></form> ';
}
?>
<?php if (count($filas) === 0) { ?>
    <p>No hay turnos para mostrar.</p>
<?php } else { ?>
    <table border="1" cellpadding="5">
        <tr>
            <th>Fecha</th><th>Hora</th>
            <?php if (!$es_paciente) { ?><th>Paciente</th><?php } ?>
            <?php if (!$es_profesional) { ?><th>Profesional</th><?php } ?>
            <th>Especialidad</th><th>Motivo</th><th>Estado</th>
            <?php if ($es_paciente || $es_profesional) { ?><th>Acciones</th><?php } ?>
        </tr>
        <?php foreach ($filas as $fila) { $t = $fila['turno']; $id = $t->getId_turno(); ?>
            <tr>
                <td><?= h($t->getFecha()) ?></td>
                <td><?= h($t->getHora_inicio()) ?></td>
                <?php if (!$es_paciente) { ?><td><?= h($fila['paciente']) ?></td><?php } ?>
                <?php if (!$es_profesional) { ?><td><?= h($fila['profesional']) ?></td><?php } ?>
                <td><?= h($fila['especialidad']) ?></td>
                <td><?= h($t->getMotivo_consulta()) ?></td>
                <td><?= h($t->getNombreEstado()) ?></td>
                <?php if ($es_paciente || $es_profesional) { ?>
                    <td>
                        <?php if ($t->estaActivo()) { ?>
                            <?php if ($es_profesional && $usuario->tienePermiso(Permiso::ACTUALIZAR_ESTADO_TURNO)) { ?>
                                <?php if ($t->getId_estado_turno() === EstadoTurno::PENDIENTE) { echo boton_turno($id, 'confirmar', 'Confirmar', $volver); } ?>
                                <?php if ($t->getId_estado_turno() === EstadoTurno::CONFIRMADO && !$t->esFuturo()) {
                                    echo boton_turno($id, 'realizado', 'Realizado', $volver);
                                    echo boton_turno($id, 'ausente', 'Ausente', $volver);
                                } ?>
                            <?php } ?>
                            <?php if ($usuario->tienePermiso(Permiso::REPROGRAMAR_TURNO)) { ?>
                                <a href="reprogramar_turno.php?id=<?= h($id) ?>&amp;volver=<?= h($volver) ?>">Reprogramar</a>
                            <?php } ?>
                            <?php if ($usuario->tienePermiso(Permiso::CANCELAR_TURNO)) { echo boton_turno($id, 'cancelar', 'Cancelar', $volver, '¿Cancelar este turno?'); } ?>
                        <?php } else { ?>
                            -
                        <?php } ?>
                    </td>
                <?php } ?>
            </tr>
        <?php } ?>
    </table>
<?php } ?>