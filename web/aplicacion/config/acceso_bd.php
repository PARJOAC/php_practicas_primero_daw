<?php

// Docker carga estas variables desde .env; no se guardan credenciales en el repositorio.
$servidorBd = getenv("MYSQL_SERVIDOR");
$usuarioBd = getenv("MYSQL_USER");
$contrasenaBd = getenv("MYSQL_PASSWORD");
$basedatosBd = getenv("MYSQL_DATABASE");

foreach (
	[
		"MYSQL_SERVIDOR" => $servidorBd,
		"MYSQL_USER" => $usuarioBd,
		"MYSQL_PASSWORD" => $contrasenaBd,
		"MYSQL_DATABASE" => $basedatosBd,
	]
	as $variable => $valor
) {
	if ($valor === false || $valor === "") {
		throw new RuntimeException(
			"Falta configurar la variable de entorno $variable.",
		);
	}
}

$puertoBd = 3306;
if (strpos($servidorBd, ":") !== false) {
	[$servidorBd, $puertoTexto] = explode(":", $servidorBd, 2);
	if ($servidorBd === "" || !ctype_digit($puertoTexto)) {
		throw new RuntimeException(
			"MYSQL_SERVIDOR debe tener el formato servidor o servidor:puerto.",
		);
	}
	$puertoBd = (int) $puertoTexto;
}
