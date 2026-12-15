<?php
require_once __DIR__ . "/funciones.php";
usuariosIniciarSesion();
$_SESSION = [];
session_destroy();
header("Location: login.php");
exit();
