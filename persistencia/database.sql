CREATE DATABASE KineDates
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE KineDates;

CREATE TABLE usuario (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL,
    apellido VARCHAR(50) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    activo BOOLEAN NOT NULL
    );

CREATE TABLE administrador (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE TABLE paciente (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE TABLE profesional (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    matricula VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT
);

CREATE TABLE telefono (
    id_telefono INT PRIMARY KEY,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    numero VARCHAR(20) NOT NULL
);

CREATE TABLE especialidad (
    id_especialidad INT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    activa BOOLEAN NOT NULL,
    id_administrador INT NOT NULL,
    FOREIGN KEY (id_administrador) REFERENCES administrador(id_usuario)
);

CREATE TABLE profesional_especialidad (
    id_profesional INT NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES PROFESIONAL (id_usuario),
    id_especialidad INT NOT NULL,
    FOREIGN KEY (id_especialidad) REFERENCES especialidad (id_especialidad)
);

CREATE TABLE estado_turno (
    id_estado_turno TINYINT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE estado_tratamiento (
    id_estado_tratamiento TINYINT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE disponibilidad (
    id_disponibilidad INT PRIMARY KEY,
    dia_semana TINYINT NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    duracion_turno INT NOT NULL,
    id_profesional INT NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario)
);

CREATE TABLE turno (
    id_turno INT PRIMARY KEY AUTO_INCREMENT,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    motivo_consulta VARCHAR (255) NOT NULL,
    id_paciente INT NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES paciente (id_usuario),
    id_profesional INT NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario),
    id_especialidad INT NOT NULL,
    FOREIGN KEY (id_especialidad) REFERENCES especialidad (id_especialidad),
    id_estado_turno TINYINT NOT NULL,
    FOREIGN KEY (id_estado_turno) REFERENCES estado_turno (id_estado_turno)
);

CREATE TABLE tratamiento (
    id_tratamiento INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_estimada_fin DATE NOT NULL,
    id_paciente INT NOT NULL,
    FOREIGN KEY (id_paciente) REFERENCES paciente (id_usuario),
    id_profesional INT NOT NULL,
    FOREIGN KEY (id_profesional) REFERENCES profesional (id_usuario),
    id_estado_tratamiento TINYINT NOT NULL,
    FOREIGN KEY (id_estado_tratamiento) REFERENCES estado_tratamiento (id_estado_tratamiento)
);

CREATE TABLE sesion (
    id_sesion INT PRIMARY KEY AUTO_INCREMENT,
    fecha DATE NOT NULL,
    observaciones TEXT NOT NULL,
    indicaciones TEXT NOT NULL,
    id_turno INT NOT NULL UNIQUE,
    FOREIGN KEY (id_turno) REFERENCES turno (id_turno),
    id_tratamiento INT NOT NULL,
    FOREIGN KEY (id_tratamiento) REFERENCES tratamiento (id_tratamiento)
);

CREATE TABLE historial_turno (
    id_registro INT PRIMARY KEY AUTO_INCREMENT,
    accion VARCHAR(30) NOT NULL,
    fecha_registro DATETIME NOT NULL,
    fecha_anterior DATE NOT NULL,
    hora_anterior TIME NOT NULL,
    id_turno INT NOT NULL,
    FOREIGN KEY (id_turno) REFERENCES turno (id_turno),
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario),
    id_estado_anterior TINYINT NOT NULL,
    FOREIGN KEY (id_estado_anterior) REFERENCES estado_turno (id_estado_turno),
    id_estado_nuevo TINYINT NOT NULL,
    FOREIGN KEY (id_estado_nuevo) REFERENCES estado_turno (id_estado_turno)
);