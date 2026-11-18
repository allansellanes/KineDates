CREATE DATABASE IF NOT EXISTS kinedates
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE kinedates;

-- ------------------------------------------------------------
-- MODULO 1: usuarios y acceso
-- ------------------------------------------------------------
CREATE TABLE usuario (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL
);

-- Las tablas hijas (administrador, paciente, profesional) comparten la PK con usuario:
-- NO llevan AUTO_INCREMENT, el id se copia del usuario que se acaba de insertar.
CREATE TABLE administrador (
    id_usuario INT PRIMARY KEY,
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
);

CREATE TABLE paciente (
    id_usuario INT PRIMARY KEY,
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
);

CREATE TABLE profesional (
    id_usuario INT PRIMARY KEY,
    matricula VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
);

CREATE TABLE telefono (
    id_telefono INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    numero VARCHAR(20) NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
);

-- ------------------------------------------------------------
-- MODULO 2: profesionales y especialidades
-- ------------------------------------------------------------
CREATE TABLE especialidad (
    id_especialidad INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    activa BOOLEAN NOT NULL,
    id_administrador INT NOT NULL,
    FOREIGN KEY (id_administrador) REFERENCES administrador (id_usuario)
);

-- Tabla intermedia de la relacion N:N. La PK compuesta evita asignar dos veces la misma especialidad.
CREATE TABLE profesional_especialidad (
    id_profesional INT NOT NULL,
    id_especialidad INT NOT NULL,
    PRIMARY KEY (id_profesional, id_especialidad),
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario),
    FOREIGN KEY (id_especialidad) REFERENCES especialidad (id_especialidad)
);

-- ------------------------------------------------------------
-- MODULO 3: agenda y disponibilidad
-- ------------------------------------------------------------
CREATE TABLE disponibilidad (
    id_disponibilidad INT PRIMARY KEY AUTO_INCREMENT,
    dia_semana TINYINT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    duracion_turno INT NOT NULL,
    id_profesional INT NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario)
);

-- ------------------------------------------------------------
-- MODULO 4: turnos
-- ------------------------------------------------------------
CREATE TABLE estado_turno (
    id_estado_turno TINYINT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE turno (
    id_turno INT PRIMARY KEY AUTO_INCREMENT,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    motivo_consulta VARCHAR(255) NOT NULL,
    id_paciente INT NOT NULL,
    id_profesional INT NOT NULL,
    id_especialidad INT NOT NULL,
    id_estado_turno TINYINT NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES paciente (id_usuario),
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario),
    FOREIGN KEY (id_especialidad) REFERENCES especialidad (id_especialidad),
    FOREIGN KEY (id_estado_turno) REFERENCES estado_turno (id_estado_turno)
);

-- fecha_anterior, hora_anterior e id_estado_anterior admiten NULL:
-- solo se completan cuando la accion es una reprogramacion o un cambio de estado.
CREATE TABLE historial_turno (
    id_registro INT PRIMARY KEY AUTO_INCREMENT,
    accion VARCHAR(30) NOT NULL,
    fecha_registro DATETIME NOT NULL,
    fecha_anterior DATE NULL,
    hora_anterior TIME NULL,
    id_turno INT NOT NULL,
    id_usuario INT NOT NULL,
    id_estado_anterior TINYINT NULL,
    id_estado_nuevo TINYINT NOT NULL,
    FOREIGN KEY (id_turno) REFERENCES turno (id_turno),
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario),
    FOREIGN KEY (id_estado_anterior) REFERENCES estado_turno (id_estado_turno),
    FOREIGN KEY (id_estado_nuevo) REFERENCES estado_turno (id_estado_turno)
);

-- ------------------------------------------------------------
-- MODULO 5: tratamientos e historial
-- ------------------------------------------------------------
CREATE TABLE estado_tratamiento (
    id_estado_tratamiento TINYINT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE tratamiento (
    id_tratamiento INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_estimada_fin DATE NOT NULL,
    id_paciente INT NOT NULL,
    id_profesional INT NOT NULL,
    id_estado_tratamiento TINYINT NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES paciente (id_usuario),
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario),
    FOREIGN KEY (id_estado_tratamiento) REFERENCES estado_tratamiento (id_estado_tratamiento)
);

-- id_turno es UNIQUE: un turno tiene como maximo una sesion.
CREATE TABLE sesion (
    id_sesion INT PRIMARY KEY AUTO_INCREMENT,
    fecha DATE NOT NULL,
    observaciones TEXT NOT NULL,
    indicaciones TEXT NOT NULL,
    id_turno INT NOT NULL UNIQUE,
    id_tratamiento INT NOT NULL,
    FOREIGN KEY (id_turno) REFERENCES turno (id_turno),
    FOREIGN KEY (id_tratamiento) REFERENCES tratamiento (id_tratamiento)
);