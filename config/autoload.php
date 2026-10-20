<?php

spl_autoload_register(function ($clase) {


    $prefijo = 'Logica\\';
    $baseDir = __DIR__ . '/../logica/';

    $ruta = $baseDir . str_replace($prefijo, '', $clase) . '.php';

    if (file_exists($ruta)) {
        require_once $ruta;
    }
})

?>