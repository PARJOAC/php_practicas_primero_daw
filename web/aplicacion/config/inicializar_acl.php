<?php
if (PHP_SAPI !== "cli") {
	http_response_code(403);
	exit("Este archivo solo se ejecuta desde la consola.");
}

require_once __DIR__ . "/acceso_bd.php";
require_once dirname(__DIR__, 2) . "/scripts/clases/ACLBD.php";

$acl = new ACLBD(
	$servidorBd,
	$usuarioBd,
	$contrasenaBd,
	$basedatosBd,
	$puertoBd,
);
if (!$acl->estaConectado()) {
	throw new RuntimeException("No se ha podido conectar con la ACL.");
}

// Permiso 2 permite consultar tablas y el 3 permite editarlas.
$codAdministrador = $acl->getCodRole("Administrador");
if ($codAdministrador === false) {
	$permisos = [2 => true, 3 => true];
	if (!$acl->anadirRole("Administrador", $permisos)) {
		throw new RuntimeException(
			"No se ha podido crear el rol Administrador.",
		);
	}
	$codAdministrador = $acl->getCodRole("Administrador");
}
if ($codAdministrador === false) {
	throw new RuntimeException("No se ha podido obtener el rol Administrador.");
}

$codConsulta = $acl->getCodRole("Consulta");
if ($codConsulta === false && !$acl->anadirRole("Consulta", [2 => true])) {
	throw new RuntimeException("No se ha podido crear el rol Consulta.");
}

if (!$acl->dameUsuarios()) {
	echo "Nick del primer administrador: ";
	$nick = trim((string) fgets(STDIN));
	echo "Nombre: ";
	$nombre = trim((string) fgets(STDIN));
	echo "Contraseña (se escribe en la consola): ";
	$contrasenaAdmin = trim((string) fgets(STDIN));

	if (
		$nick === "" ||
		$contrasenaAdmin === "" ||
		!$acl->anadirUsuario(
			$nombre,
			$nick,
			$contrasenaAdmin,
			(int) $codAdministrador,
		)
	) {
		throw new RuntimeException(
			"No se ha podido crear el primer administrador.",
		);
	}
	echo "Administrador creado correctamente.\n";
} else {
	echo "Roles iniciales preparados. Ya existen usuarios en la ACL.\n";
}
