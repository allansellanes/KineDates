-- NO OLVIDARME DE: CAMBIAR LAS CONTRASEÑAS DE EJEMMPLO ANTES DE USAR.

-- admin: control total sobre la base de datos
CREATE USER 'admin'@'localhost' IDENTIFIED BY 'CAMBIAR_admin_123';
GRANT ALL PRIVILEGES ON kinedates.* TO 'admin'@'localhost';

-- app_user: el que usa la aplicacion PHP. Solo datos, NO puede crear, alterar ni eliminar tablas.
CREATE USER 'app_user'@'localhost' IDENTIFIED BY 'CAMBIAR_app_123';
GRANT SELECT, INSERT, UPDATE, DELETE ON kinedates.* TO 'app_user'@'localhost';

-- analyst: solo lectura
CREATE USER 'analyst'@'localhost' IDENTIFIED BY 'CAMBIAR_analyst_123';
GRANT SELECT ON kinedates.* TO 'analyst'@'localhost';

FLUSH PRIVILEGES;