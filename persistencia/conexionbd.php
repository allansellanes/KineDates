<?php

//DATOS PARA LA CONEXIÓN
$host = "localhost";
$bd = "KineDates";
$user = "root";
$password = "";
$charset = "utf8mb4";

//CADENA DE CONEXIÓN
$dsn = "mysql:host=$host;dbname=$bd;charset=$charset";

//OPCIONES DE CONFIGURACIÓN
$opciones = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

//CREACIÓN DE LA CONEXIÓN
try {
    $pdo = new PDO($dsn, $user, $password, $opciones);
    echo "Conexión exitosa a PDO" . "<br>";
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}



try {
    $consulta = $pdo->query("SELECT COUNT(*) AS total FROM usuario");
    $fila = $consulta->fetch();
} catch (PDOException $e) {
        die("Error al ejecutar la consulta: " . $e->getMessage());
    }


echo "Registros en la tabla 'usuario': " . $fila['total'] . "<br>";



?>