<?php

$servidor = getenv('MYSQL_SERVIDOR') ?: 'bd';
$usuario = getenv('MYSQL_USER') ?: '';
$contrasenia = getenv('MYSQL_PASSWORD') ?: '';
$basedatos = getenv('MYSQL_DATABASE') ?: 'practica9';
$puerto = null;

if (strpos($servidor, ':') !== false) {
    [$servidor, $puertoTexto] = explode(':', $servidor, 2);
    $puerto = (int) $puertoTexto;
}

function conectar_bd(): mysqli
{
    global $servidor, $usuario, $contrasenia, $basedatos, $puerto;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conexion = mysqli_init();
    $conexion->real_connect($servidor, $usuario, $contrasenia, $basedatos, $puerto ?: 3306);
    $conexion->set_charset('utf8mb4');
    return $conexion;
}
