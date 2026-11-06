-- Datos fijos que necesita el sistema para funcionar.
-- ACORDARME: Los id tienen que coincidir con las constantes de las clases EstadoTurno y EstadoTratamiento.
USE kinedates;

INSERT INTO estado_turno (id_estado_turno, nombre) VALUES
(1, 'Pendiente'),
(2, 'Confirmado'),
(3, 'Realizado'),
(4, 'Cancelado'),
(5, 'Ausente');

INSERT INTO estado_tratamiento (id_estado_tratamiento, nombre) VALUES
(1, 'En curso'),
(2, 'Suspendido'),
(3, 'Finalizado');