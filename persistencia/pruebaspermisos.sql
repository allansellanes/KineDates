-- ============================================================
-- KineDates - pruebas_permisos.sql
-- Demostracion de los permisos de admin, app_user y analyst.
-- NO se ejecuta de una sola vez: cada bloque se ejecuta CONECTADO con el usuario indicado, por ejemplo:
--     mysql -u analyst -p kinedates
-- y se pegan las sentencias del bloque. Debajo de cada una esta el resultado esperado.
-- ============================================================

-- ------------------------------------------------------------
-- BLOQUE 1: analyst (solo lectura)
-- ------------------------------------------------------------
-- PERMITIDO: consultar tablas y vistas
SELECT COUNT(*) FROM turno;
SELECT * FROM v_resumen_turnos_profesional;

-- NO PERMITIDO: insertar, modificar y eliminar
INSERT INTO especialidad (nombre, descripcion, activa, id_administrador) VALUES ('Prueba', 'x', 1, 1);
-- ERROR 1142 (42000): INSERT command denied to user 'analyst'@'localhost' for table 'especialidad'
UPDATE especialidad SET activa = 0 WHERE id_especialidad = 1;
-- ERROR 1142 (42000): UPDATE command denied to user 'analyst'@'localhost' for table 'especialidad'
DELETE FROM sesion WHERE id_sesion = 1;
-- ERROR 1142 (42000): DELETE command denied to user 'analyst'@'localhost' for table 'sesion'

-- ------------------------------------------------------------
-- BLOQUE 2: app_user (usuario de la aplicacion: datos si, estructura no)
-- ------------------------------------------------------------
-- PERMITIDO: SELECT, INSERT, UPDATE y DELETE (se usa una transaccion y se deshace para no alterar los datos)
START TRANSACTION;
INSERT INTO especialidad (nombre, descripcion, activa, id_administrador) VALUES ('Prueba de permisos', 'x', 1, 1);
UPDATE especialidad SET descripcion = 'y' WHERE nombre = 'Prueba de permisos';
SELECT * FROM especialidad WHERE nombre = 'Prueba de permisos';
DELETE FROM especialidad WHERE nombre = 'Prueba de permisos';
ROLLBACK;

-- NO PERMITIDO: crear, alterar y eliminar estructuras
CREATE TABLE prueba (id INT);
-- ERROR 1142 (42000): CREATE command denied to user 'app_user'@'localhost' for table 'prueba'
ALTER TABLE usuario ADD COLUMN prueba INT;
-- ERROR 1142 (42000): ALTER command denied to user 'app_user'@'localhost' for table 'usuario'
DROP TABLE sesion;
-- ERROR 1142 (42000): DROP command denied to user 'app_user'@'localhost' for table 'sesion'

-- ------------------------------------------------------------
-- BLOQUE 3: admin (control total)
-- ------------------------------------------------------------
-- PERMITIDO: modificar la estructura y los datos
CREATE TABLE prueba_admin (id INT PRIMARY KEY);
ALTER TABLE prueba_admin ADD COLUMN nombre VARCHAR(20);
INSERT INTO prueba_admin (id, nombre) VALUES (1, 'x');
DROP TABLE prueba_admin;
-- Las cuatro sentencias se ejecutan sin error.