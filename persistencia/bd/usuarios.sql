-- ============================================================
-- KineDates - usuarios.sql
-- Crea los tres usuarios de MySQL del proyecto y les asigna sus permisos.
-- Se ejecuta como root, DESPUES de estructura.sql.
-- IMPORTANTE: cambiar las contraseñas de ejemplo antes de usar en produccion
-- (la de app_user tiene que ser la misma que figura en persistencia/conexiondb.php).
-- ============================================================

-- Se borran primero por si el script se ejecuta mas de una vez
DROP USER IF EXISTS 'admin'@'localhost';
DROP USER IF EXISTS 'app_user'@'localhost';
DROP USER IF EXISTS 'analyst'@'localhost';

-- admin: control total sobre la base de datos (estructura y datos)
CREATE USER 'admin'@'localhost' IDENTIFIED BY 'CAMBIAR_admin_123';
GRANT ALL PRIVILEGES ON kinedates.* TO 'admin'@'localhost';

-- app_user: el que usa la aplicacion PHP.
-- Solo puede trabajar con los datos: NO puede crear, alterar ni eliminar tablas.
CREATE USER 'app_user'@'localhost' IDENTIFIED BY 'CAMBIAR_app_123';
GRANT SELECT, INSERT, UPDATE, DELETE ON kinedates.* TO 'app_user'@'localhost';

-- analyst: solo lectura. No puede insertar, modificar ni eliminar registros.
CREATE USER 'analyst'@'localhost' IDENTIFIED BY 'CAMBIAR_analyst_123';
GRANT SELECT ON kinedates.* TO 'analyst'@'localhost';

FLUSH PRIVILEGES;

-- Para comprobar los permisos de cada usuario:
--   SHOW GRANTS FOR 'admin'@'localhost';
--   SHOW GRANTS FOR 'app_user'@'localhost';
--   SHOW GRANTS FOR 'analyst'@'localhost';
-- Las pruebas de operaciones permitidas y no permitidas estan en pruebas_permisos.sql