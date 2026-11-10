<?php
$archivo = __DIR__ . '/../persistencia/interfaces/iusuariorepositorio.php';

echo 'Ruta: ' . realpath($archivo) . '<br>';
echo 'Existe: ' . (file_exists($archivo) ? 'SI' : 'NO') . '<br>';

if (file_exists($archivo)) {
    echo 'Tamaño: ' . filesize($archivo) . ' bytes<br>';
    echo '<pre>' . htmlspecialchars(substr(file_get_contents($archivo), 0, 600)) . '</pre>';
}

echo '<hr>Carpeta persistencia/interfaces:<pre>';
print_r(scandir(__DIR__ . '/../persistencia/interfaces'));
echo '</pre>';