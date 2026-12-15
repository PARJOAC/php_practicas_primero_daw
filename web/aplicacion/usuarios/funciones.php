<?php
require_once dirname(__DIR__, 2) . "/cabecera.php";
require_once dirname(__DIR__) . "/config/acceso_bd.php";
require_once dirname(__DIR__, 2) . "/scripts/clases/ACLBD.php";

function usuariosConexion(): mysqli
{
	static $bd = null;
	global $servidorBd, $usuarioBd, $contrasenaBd, $basedatosBd, $puertoBd;
	if ($bd === null) {
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		$bd = new mysqli(
			$servidorBd,
			$usuarioBd,
			$contrasenaBd,
			$basedatosBd,
			$puertoBd,
		);
		$bd->set_charset("utf8mb4");
	}
	return $bd;
}

function usuariosAcl(): ACLBD
{
	static $acl = null;
	global $servidorBd, $usuarioBd, $contrasenaBd, $basedatosBd, $puertoBd;
	if ($acl === null) {
		$acl = new ACLBD(
			$servidorBd,
			$usuarioBd,
			$contrasenaBd,
			$basedatosBd,
			$puertoBd,
			usuariosConexion(),
		);
	}
	return $acl;
}

function usuariosIniciarSesion(): void
{
	if (session_status() !== PHP_SESSION_ACTIVE) {
		session_start();
	}
}

function usuariosToken(): string
{
	usuariosIniciarSesion();
	if (!isset($_SESSION["token_usuarios"])) {
		$_SESSION["token_usuarios"] = bin2hex(random_bytes(32));
	}
	return $_SESSION["token_usuarios"];
}

function usuariosComprobarToken(): void
{
	$token = $_POST["token"] ?? "";
	if (!is_string($token) || !hash_equals(usuariosToken(), $token)) {
		http_response_code(403);
		exit(
			"La solicitud ha caducado. Recarga la página e inténtalo de nuevo."
		);
	}
}

// Las páginas comprueban los permisos actuales en la ACL, no solo al iniciar sesión.
function usuariosRequerirPermisos(bool $edicion = false): void
{
	usuariosIniciarSesion();
	$codigo = filter_var(
		$_SESSION["cod_acl_usuario"] ?? null,
		FILTER_VALIDATE_INT,
	);
	if (!$codigo) {
		header("Location: /aplicacion/usuarios/login.php");
		exit();
	}
	$acl = usuariosAcl();
	if (
		!$acl->existeCodUsuario((int) $codigo) ||
		$acl->getBorrado((int) $codigo)
	) {
		unset($_SESSION["cod_acl_usuario"]);
		header("Location: /aplicacion/usuarios/login.php");
		exit();
	}
	if (
		!$acl->getPermiso((int) $codigo, 2) ||
		($edicion && !$acl->getPermiso((int) $codigo, 3))
	) {
		http_response_code(403);
		usuariosIniciarPagina("Acceso denegado");
		echo '<p>No tienes permiso para realizar esta operación.</p><p><a href="index.php">Volver a usuarios</a></p>';
		usuariosCerrarPagina();
		exit();
	}
}

function usuariosTexto($valor): string
{
	return is_string($valor) ? trim($valor) : "";
}

function usuariosEscapar(string $valor): string
{
	return htmlspecialchars($valor, ENT_QUOTES, "UTF-8");
}

// Solo se usan métodos de ACLBD para consultar los datos de la ACL.
function usuariosObtener(int $codigo): array|false
{
	$acl = usuariosAcl();
	$nicks = $acl->dameUsuarios();
	if (!isset($nicks[$codigo])) {
		return false;
	}
	$nombre = $acl->getNombre($codigo);
	$rol = $acl->getUsuarioRole($codigo);
	if ($nombre === false || $rol === false) {
		throw new RuntimeException(
			"No se han podido consultar los datos del usuario.",
		);
	}
	return [
		"codigo" => $codigo,
		"nick" => $nicks[$codigo],
		"nombre" => $nombre,
		"rol" => $rol,
		"borrado" => $acl->getBorrado($codigo),
	];
}

function usuariosDesdeParametro(): array
{
	$codigo = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
	$usuario = $codigo && $codigo > 0 ? usuariosObtener((int) $codigo) : false;
	if ($usuario === false) {
		http_response_code(404);
		exit("No se ha encontrado el usuario indicado.");
	}
	return $usuario;
}

function usuariosValidarDatosPersonales(
	string $nick,
	string $nombre,
	bool $nuevo,
): array {
	$errores = [];
	foreach (["nick" => $nick, "nombre" => $nombre] as $campo => $valor) {
		// El SQL de la ACL usa utf8 de tres bytes.
		if (
			!mb_check_encoding($valor, "UTF-8") ||
			preg_match("/[\x{10000}-\x{10FFFF}]/u", $valor) ||
			mb_strlen($valor) > 50
		) {
			$errores[$campo] =
				"Usa hasta 50 caracteres compatibles con la ACL.";
		}
	}
	if ($nuevo && $nick === "") {
		$errores["nick"] = "El nick es obligatorio.";
	}
	return $errores;
}

function usuariosValidar(
	string $nick,
	string $nombre,
	int $rol,
	array $roles,
	bool $nuevo,
): array {
	$errores = usuariosValidarDatosPersonales($nick, $nombre, $nuevo);
	if (!isset($roles[$rol])) {
		$errores["rol"] = "Selecciona un rol válido.";
	}
	return $errores;
}

function usuariosIniciarPagina(string $titulo): void
{
	inicioCabecera($titulo);
	finCabecera();
	inicioCuerpo($titulo);
}

function usuariosCerrarPagina(): void
{
	finCuerpo();
}

function usuariosCampos(
	string $nick,
	string $nombre,
	int $rol,
	array $roles,
	array $errores,
	bool $nuevo,
): void {
	?>
    <label for="nick">Nick</label>
    <input id="nick" name="nick" value="<?= usuariosEscapar(
    	$nick,
    ) ?>" maxlength="50" <?= $nuevo ? "required" : "readonly" ?>>
    <?php if (isset($errores["nick"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["nick"],
) ?></p><?php } ?>
    <label for="nombre">Nombre</label>
    <input id="nombre" name="nombre" value="<?= usuariosEscapar(
    	$nombre,
    ) ?>" maxlength="50">
    <?php if (
    	isset($errores["nombre"])
    ) { ?><p class="error"><?= usuariosEscapar(
	$errores["nombre"],
) ?></p><?php } ?>
    <label for="rol">Rol</label>
    <select id="rol" name="rol" required>
        <option value="">Selecciona un rol</option>
        <?php foreach ($roles as $codigo => $etiqueta) { ?>
            <option value="<?= (int) $codigo ?>" <?= (int) $codigo === $rol
	? "selected"
	: "" ?>><?= usuariosEscapar($etiqueta) ?></option>
        <?php } ?>
    </select>
    <?php if (isset($errores["rol"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["rol"],
) ?></p><?php } ?>
    <?php
}
