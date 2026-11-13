-- ============================================================
-- KineDates - consultas.sql
-- Diez consultas documentadas. Cada una responde a una necesidad real del sistema.
-- Se ejecuta despues de estructura.sql, datos.sql y vistas.sql.
-- Elementos que se usan: WHERE, JOIN, COUNT, SUM, AVG, MAX, MIN, GROUP BY, ORDER BY (y HAVING).
-- ============================================================
USE kinedates;

-- ------------------------------------------------------------
-- 1) Pacientes con la cuenta activa, ordenados por apellido.
--    Necesidad: listado de pacientes que pueden reservar turnos.
--    Usa: JOIN, WHERE, ORDER BY.
-- ------------------------------------------------------------
SELECT u.id_usuario, u.apellido, u.nombre, u.email
FROM usuario u
INNER JOIN paciente p ON p.id_usuario = u.id_usuario
WHERE u.activo = 1
ORDER BY u.apellido, u.nombre;

-- ------------------------------------------------------------
-- 2) Cantidad de turnos en cada estado.
--    Necesidad: panorama general de la clinica (cuantos turnos se realizaron, se cancelaron, etc.).
--    Usa: COUNT, JOIN, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT et.nombre AS estado, COUNT(t.id_turno) AS cantidad
FROM estado_turno et
LEFT JOIN turno t ON t.id_estado_turno = et.id_estado_turno
GROUP BY et.id_estado_turno, et.nombre
ORDER BY cantidad DESC;

-- ------------------------------------------------------------
-- 3) Turnos realizados por cada profesional.
--    Necesidad: saber que profesionales atendieron mas pacientes.
--    Usa: COUNT, JOIN, WHERE, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS profesional, COUNT(t.id_turno) AS turnos_realizados
FROM turno t
INNER JOIN usuario u ON u.id_usuario = t.id_profesional
WHERE t.id_estado_turno = 3
GROUP BY t.id_profesional, u.nombre, u.apellido
ORDER BY turnos_realizados DESC;

-- ------------------------------------------------------------
-- 4) Horas de atencion semanales que ofrece cada profesional.
--    Necesidad: planificar la capacidad de atencion de la clinica.
--    Usa: SUM, JOIN, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS profesional,
       SUM(TIME_TO_SEC(d.hora_fin) - TIME_TO_SEC(d.hora_inicio)) / 3600 AS horas_semanales
FROM disponibilidad d
INNER JOIN usuario u ON u.id_usuario = d.id_profesional
GROUP BY d.id_profesional, u.nombre, u.apellido
ORDER BY horas_semanales DESC;

-- ------------------------------------------------------------
-- 5) Duracion promedio de los turnos que ofrece cada profesional, en minutos.
--    Necesidad: comparar el ritmo de atencion entre profesionales.
--    Usa: AVG, JOIN, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS profesional, AVG(d.duracion_turno) AS minutos_promedio
FROM disponibilidad d
INNER JOIN usuario u ON u.id_usuario = d.id_profesional
GROUP BY d.id_profesional, u.nombre, u.apellido
ORDER BY minutos_promedio;

-- ------------------------------------------------------------
-- 6) Primer y ultimo turno de cada paciente, con la cantidad total.
--    Necesidad: conocer desde cuando y hasta cuando se atiende a cada paciente.
--    Usa: MIN, MAX, COUNT, JOIN, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS paciente,
       MIN(t.fecha) AS primer_turno,
       MAX(t.fecha) AS ultimo_turno,
       COUNT(t.id_turno) AS total_turnos
FROM turno t
INNER JOIN usuario u ON u.id_usuario = t.id_paciente
GROUP BY t.id_paciente, u.nombre, u.apellido
ORDER BY total_turnos DESC, paciente;

-- ------------------------------------------------------------
-- 7) Las tres especialidades mas solicitadas.
--    Necesidad: decidir en que especialidades conviene ampliar la disponibilidad.
--    Usa: COUNT, JOIN, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT e.nombre AS especialidad, COUNT(t.id_turno) AS turnos
FROM turno t
INNER JOIN especialidad e ON e.id_especialidad = t.id_especialidad
GROUP BY e.id_especialidad, e.nombre
ORDER BY turnos DESC
LIMIT 3;

-- ------------------------------------------------------------
-- 8) Pacientes con dos o mas turnos cancelados o con ausencia.
--    Necesidad: detectar pacientes que suelen faltar o cancelar para poder contactarlos.
--    Usa: COUNT, JOIN, WHERE, GROUP BY, HAVING, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS paciente, u.email, COUNT(t.id_turno) AS turnos_perdidos
FROM turno t
INNER JOIN usuario u ON u.id_usuario = t.id_paciente
WHERE t.id_estado_turno IN (4, 5)
GROUP BY t.id_paciente, u.nombre, u.apellido, u.email
HAVING COUNT(t.id_turno) >= 2
ORDER BY turnos_perdidos DESC, paciente;

-- ------------------------------------------------------------
-- 9) Tratamientos en curso con la cantidad de sesiones registradas.
--    Necesidad: seguimiento de los tratamientos que todavia estan activos.
--    Usa: COUNT, JOIN (LEFT JOIN), WHERE, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT tr.nombre AS tratamiento,
       CONCAT(u.nombre, ' ', u.apellido) AS paciente,
       tr.fecha_estimada_fin,
       COUNT(s.id_sesion) AS sesiones
FROM tratamiento tr
INNER JOIN usuario u ON u.id_usuario = tr.id_paciente
LEFT JOIN sesion s ON s.id_tratamiento = tr.id_tratamiento
WHERE tr.id_estado_tratamiento = 1
GROUP BY tr.id_tratamiento, tr.nombre, u.nombre, u.apellido, tr.fecha_estimada_fin
ORDER BY sesiones DESC, tr.fecha_estimada_fin;

-- ------------------------------------------------------------
-- 10) Cantidad de reprogramaciones de turnos por paciente, con la fecha de la ultima.
--     Necesidad: auditoria: ver que pacientes cambian sus turnos con mas frecuencia.
--     Usa: COUNT, MAX, JOIN, WHERE, GROUP BY, ORDER BY.
-- ------------------------------------------------------------
SELECT CONCAT(u.nombre, ' ', u.apellido) AS paciente,
       COUNT(h.id_registro) AS reprogramaciones,
       MAX(h.fecha_registro) AS ultima_reprogramacion
FROM historial_turno h
INNER JOIN usuario u ON u.id_usuario = h.id_usuario
WHERE h.accion = 'reprogramacion'
GROUP BY h.id_usuario, u.nombre, u.apellido
ORDER BY reprogramaciones DESC, ultima_reprogramacion DESC;