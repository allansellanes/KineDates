<?php
// reorganizar.php - Reorganiza KineDatesApp UNA SOLA VEZ.
//   * persistencia/bd/                 <- los archivos .sql
//   * public/views/                    <- las pantallas
//   * public/views/private_views/      <- las partes internas (login requerido, pie, tabla de turnos) con acceso web bloqueado
// Uso (desde la carpeta del proyecto, la que tiene config/, public/, persistencia/):
//     C:\xampp\php\php.exe reorganizar.php
// Antes de tocar nada hace una copia de public/ en respaldo_public/.

if (PHP_SAPI !== 'cli') { die("Ejecutar desde la terminal.\n"); }
$raiz = __DIR__;
foreach (array('public/menu.php', 'config/autoload.php', 'persistencia') as $r) {
    if (!file_exists("$raiz/$r")) { die("No encuentro $r. Pone este archivo en la carpeta raiz del proyecto.\n"); }
}
if (is_dir("$raiz/public/views")) { die("public/views ya existe: parece que ya se reorganizo. No se hizo nada.\n"); }

function copiar($o, $d) {
    if (is_dir($o)) { @mkdir($d, 0777, true); foreach (scandir($o) as $f) { if ($f !== '.' && $f !== '..') copiar("$o/$f", "$d/$f"); } }
    else { copy($o, $d); }
}
function leer($ruta) { return file_get_contents($ruta); }
function cambiar($ruta, $pares) {
    $t = leer($ruta); $orig = $t;
    foreach ($pares as $de => $a) { $t = str_replace($de, $a, $t); }
    if ($t !== $orig) { file_put_contents($ruta, $t); }
}

// 0) respaldo
if (is_dir("$raiz/respaldo_public")) { die("Ya existe respaldo_public/. Borralo o renombralo y volve a ejecutar.\n"); }
copiar("$raiz/public", "$raiz/respaldo_public");
echo "Respaldo de public/ en respaldo_public/\n";

// 1) SQL -> persistencia/bd
@mkdir("$raiz/persistencia/bd", 0777, true);
foreach (glob("$raiz/persistencia/*.sql") as $s) {
    rename($s, "$raiz/persistencia/bd/" . basename($s));
    echo "  SQL movido: " . basename($s) . "\n";
}

// 2) pantallas -> public/views ; partes internas -> public/views/private_views
$quedan = array('index.php', 'login.php', 'registro.php', 'logout.php', 'menu.php');
$internas = array('requiere_login.php', 'pie.php', 'tabla_turnos.php');
@mkdir("$raiz/public/views/private_views", 0777, true);
$pantallas = array();
foreach (glob("$raiz/public/*.php") as $f) {
    $n = basename($f);
    if (in_array($n, $quedan, true)) continue;
    if (in_array($n, $internas, true)) { rename($f, "$raiz/public/views/private_views/$n"); continue; }
    rename($f, "$raiz/public/views/$n");
    $pantallas[] = $n;
}
// login.html era una prueba vieja: queda en public/ (borrarlo si no se usa)

// bloquear el acceso web directo a las partes internas (Apache)
file_put_contents("$raiz/public/views/private_views/.htaccess",
"# Estas partes solo las incluyen las pantallas con require; no se abren desde el navegador.\nRequire all denied\n");

// 3) rutas dentro de las pantallas de views/
foreach ($pantallas as $n) {
    cambiar("$raiz/public/views/$n", array(
        "__DIR__ . '/requiere_login.php'" => "__DIR__ . '/private_views/requiere_login.php'",
        "__DIR__ . '/pie.php'"            => "__DIR__ . '/private_views/pie.php'",
        "__DIR__ . '/tabla_turnos.php'"   => "__DIR__ . '/private_views/tabla_turnos.php'",
        'href="css/estilo.css"'           => 'href="../css/estilo.css"',
        'href="menu.php"'                 => 'href="../menu.php"',
        "redirigir('menu.php')"           => "redirigir('../menu.php')",
        "'menu.php';"                     => "'../menu.php';",
    ));
}
// 4) requiere_login.php (ahora esta 2 niveles mas adentro)
cambiar("$raiz/public/views/private_views/requiere_login.php", array(
    "__DIR__ . '/../config/autoload.php'" => "__DIR__ . '/../../../config/autoload.php'",
    "__DIR__ . '/../config/config.php'"   => "__DIR__ . '/../../../config/config.php'",
    "header('Location: login.php');"      => "header('Location: ../login.php');",
    "//    require_once __DIR__ . '/requiere_login.php';" => "//    require_once __DIR__ . '/private_views/requiere_login.php';",
));
// 5) paginas que se quedaron en public/
$pares_menu = array();
foreach (array('usuarios','profesionales_admin','especialidades_admin','profesionales','especialidades','disponibilidad','agenda','reservar_turno','turnos','historial') as $p) {
    $pares_menu["'$p.php')"] = "'views/$p.php')";
}
$pares_menu["__DIR__ . '/pie.php'"] = "__DIR__ . '/views/private_views/pie.php'";
$pares_menu['href="perfil.php"'] = 'href="views/perfil.php"';
cambiar("$raiz/public/menu.php", $pares_menu);
foreach (array('login.php', 'registro.php', 'logout.php') as $n) {
    cambiar("$raiz/public/$n", array("__DIR__ . '/pie.php'" => "__DIR__ . '/views/private_views/pie.php'"));
}
echo "Listo. Pantallas movidas: " . count($pantallas) . "\n";
echo "Abri http://localhost/KineDatesApp/public/ y proba el login y el menu.\n";
echo "Si algo sale mal: borra public/ y renombra respaldo_public/ a public/.\n";