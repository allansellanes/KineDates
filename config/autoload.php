<?php

spl_autoload_register(function ($Usuario) {


    $prefijo = 'Logica\\';
    $baseDir = __DIR__ . '/../logica/';

    $ruta = $baseDir . str_replace($prefijo, '', $Usuario) . '.php';

    if (file_exists($ruta)) {
        require_once $ruta;
    }
})

?>