<?php
require_once __DIR__ . '/../persistencia/conexiondb.php';
use KineDates\Persistencia\ConexionDB;

try {
    $pdo = ConexionDB::getInstance()->getConexion();
    echo "Conexión a la base de datos exitosa.";

    //PRUEBA DE LECTURA: deberían aparecer los 5 datos que insertó datos.sql
    $consulta = $pdo->query("SELECT * FROM estado_turno ORDER BY id_estado_turno");
    foreach ($consulta->fetchall() as $estado) {
        echo $estado['id_estado_turno'] . " - " . $estado['nombre'] . "<br>";
    }
}   catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}

require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/config.php';

use KineDates\Logica\Modelos\Paciente;
use KineDates\Logica\Modelos\Profesional;
use KineDates\Logica\Modelos\Administrador;
use KineDates\Logica\Modelos\Especialidad;
use KineDates\Logica\Modelos\Telefono;
use KineDates\Logica\Modelos\Permiso;
use KineDates\Logica\Excepciones\ValidacionException;
//PRUEBAS TEMPORALES DE LAS ENTIDADES (se borra despues)
//La contraseña tiene que ser un hash, no texto plano
$hash = password_hash("password123", PASSWORD_DEFAULT);

//PRUEBA 1: paciente con un telefono
$paciente = new Paciente(null, "Juan", "Perez", "juan@example.com", $hash);
$paciente->agregarTelefono(new Telefono(null, "099 123 456"));

echo "<b>Paciente</b><br>";
echo $paciente->getNombreCompleto() . " - Rol: " . $paciente->getRol() . "<br>";
echo "Telefono: " . $paciente->getTelefonos()[0]->getNumero() . "<br>";
echo "Puede reservar turnos: " . ($paciente->tienePermiso(Permiso::RESERVAR_TURNO) ? "si" : "no") . "<br>";
echo "Puede gestionar usuarios: " . ($paciente->tienePermiso(Permiso::GESTIONAR_USUARIOS) ? "si" : "no") . "<br><br>";

//PRUEBA 2: administrador
$admin = new Administrador(null, "Laura", "Gomez", "laura@example.com", $hash);

echo "<b>Administrador</b><br>";
echo $admin->getNombreCompleto() . " - Rol: " . $admin->getRol() . "<br>";
echo "Puede gestionar usuarios: " . ($admin->tienePermiso(Permiso::GESTIONAR_USUARIOS) ? "si" : "no") . "<br>";
echo "Puede reservar turnos: " . ($admin->tienePermiso(Permiso::RESERVAR_TURNO) ? "si" : "no") . "<br><br>";

//PRUEBA 3: profesional con dos especialidades
$especialidad1 = new Especialidad(null, "Kinesiología deportiva", "Lesiones de deportistas", 1);
$especialidad2 = new Especialidad(null, "Rehabilitación", null, 1);

$profesional = new Profesional(null, "Ana", "Lopez", "ana@example.com", $hash, "ab-123", "Más de 10 años de experiencia");
$profesional->agregarEspecialidad($especialidad1);
$profesional->agregarEspecialidad($especialidad2);

echo "<b>Profesional</b><br>";
echo $profesional->getNombreCompleto() . " - Matricula: " . $profesional->getMatricula() . "<br>";
echo "Especialidades: " . count($profesional->getEspecialidades()) . "<br>";
echo "Puede gestionar disponibilidad: " . ($profesional->tienePermiso(Permiso::GESTIONAR_DISPONIBILIDAD) ? "si" : "no") . "<br><br>";

//PRUEBAS QUE TIENEN QUE FALLAR (cada una tiene que mostrar un mensaje de error)
echo "<b>Errores esperados</b><br>";

//Nombre vacio
try {
    $malo = new Paciente(null, "", "Perez", "otro@example.com", $hash);
} catch (ValidacionException $e) {
    echo "1) " . $e->getMessage() . "<br>";
}

//Contraseña en texto plano
try {
    $malo = new Paciente(null, "Pedro", "Diaz", "pedro@example.com", "password123");
} catch (ValidacionException $e) {
    echo "2) " . $e->getMessage() . "<br>";
}

//Telefono repetido (mismo numero escrito distinto)
try {
    $paciente->agregarTelefono(new Telefono(null, "099123456"));
} catch (ValidacionException $e) {
    echo "3) " . $e->getMessage() . "<br>";
}

//Especialidad repetida
try {
    $profesional->agregarEspecialidad(new Especialidad(null, "rehabilitación", null, 1));
} catch (ValidacionException $e) {
    echo "4) " . $e->getMessage() . "<br>";
}

//Matricula vacia
try {
    $malo = new Profesional(null, "Mario", "Ruiz", "mario@example.com", $hash, "");
} catch (ValidacionException $e) {
    echo "5) " . $e->getMessage() . "<br>";
}