<?php
spl_autoload_register(function ($clase) {
    $prefijo = 'KineDates\\';

    // Solo cargamos clases de nuestro proyecto
    if (strpos($clase, $prefijo) !== 0) {
        return;
    }

    // Sacamos "KineDates\" y convertimos el namespace en ruta
    $relativa = substr($clase, strlen($prefijo));
    $ruta = strtolower(str_replace('\\', '/', $relativa));

    $archivo = __DIR__ . '/../' . $ruta . '.php';

    if (file_exists($archivo)) {
        require_once $archivo;
    }
});