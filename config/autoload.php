<?php

spl_autoload_register(function ($clase) {


    $prefijo = 'KineDates\\';
    $baseDir = __DIR__ . '/../';

    $ruta = $baseDir . str_replace('\\', '/', strtolower(str_replace($prefijo, '', $clase))) . '.php';  

    if (file_exists($ruta)) {
        require_once $ruta;
    }
});

?>