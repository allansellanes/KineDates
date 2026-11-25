USE kinedates;
DROP VIEW IF EXISTS v_agenda_turnos;
CREATE VIEW v_agenda_turnos AS
SELECT t.id_turno,
       t.fecha,
       t.hora_inicio,
       et.nombre AS estado,
       CONCAT(up.nombre, ' ', up.apellido) AS paciente,
       up.email AS correo_paciente,
       CONCAT(upr.nombre, ' ', upr.apellido) AS profesional,
       e.nombre AS especialidad,
       t.motivo_consulta
FROM turno t
INNER JOIN estado_turno et ON et.id_estado_turno = t.id_estado_turno -- une cada turno con su estado mediante la FK.
INNER JOIN usuario up ON up.id_usuario = t.id_paciente -- busca los datos del paciente en usuario.
INNER JOIN usuario upr ON upr.id_usuario = t.id_profesional -- busca los datos del profesional, también en usuario.
INNER JOIN especialidad e ON e.id_especialidad = t.id_especialidad; -- une con la especialidad.