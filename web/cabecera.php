<?php

//No mostrar ningún error
error_reporting(0);

date_default_timezone_set('Europe/Madrid');

define("RUTABASE", dirname(__FILE__));
//define("MODO_TRABAJO","produccion"); //en "produccion o en desarrollo
define("MODO_TRABAJO", "desarrollo"); //en "produccion o en desarrollo

if (MODO_TRABAJO == "produccion")
    error_reporting(0);
else
    error_reporting(E_ALL);

spl_autoload_register(function ($clase) {
    $rutas = [
        RUTABASE . "/scripts/clases/",
        RUTABASE . "/scripts/librerias/"
    ];
    foreach ($rutas as $ruta) {
        $fichero = $ruta . $clase . ".php";
        if (file_exists($fichero)) {
            require_once($fichero);
            return;
        }
    }
    throw new Exception("La clase $clase no se ha encontrado.");
});

include(RUTABASE . "/aplicacion/plantilla/plantilla.php");

//creo todos los objetos que necesita mi aplicación
