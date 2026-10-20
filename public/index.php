<?php
require_once __DIR__ . '/../config/autoload.php';

use Logica\Usuario;

$usuario = new Usuario("1", "Juan", "Perez", "juan@example.com", "password123", "1234567890");


echo "Nombre: " . $usuario->getNombre() . "<br>";

require_once __DIR__ . '/../persistencia/database.php';

$database = new Persistencia\Database();
$pdo = $database->conectar();


?>