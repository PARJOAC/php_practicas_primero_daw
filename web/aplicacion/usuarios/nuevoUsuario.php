<?php
require_once __DIR__ . "/funciones.php";
usuariosRequerirPermisos(true);

$acl = usuariosAcl();
$roles = $acl->dameRoles();
$nick = "";
$nombre = "";
$rol = 0;
$errores = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	usuariosComprobarToken();
	$nick = mb_strtolower(usuariosTexto($_POST["nick"] ?? ""));
	$nombre = usuariosTexto($_POST["nombre"] ?? "");
	$rol = filter_var($_POST["rol"] ?? null, FILTER_VALIDATE_INT) ?: 0;
	$contrasena = is_string($_POST["contrasena"] ?? null)
		? $_POST["contrasena"]
		: "";
	$confirmar = is_string($_POST["confirmar_contrasena"] ?? null)
		? $_POST["confirmar_contrasena"]
		: "";
	$errores = usuariosValidar($nick, $nombre, $rol, $roles, true);
	if ($contrasena === "") {
		$errores["contrasena"] = "La contraseña es obligatoria.";
	} elseif ($contrasena !== $confirmar) {
		$errores["contrasena"] = "Las contraseñas no coinciden.";
	}
	if (!isset($errores["nick"]) && $acl->existeUsuario($nick)) {
		$errores["nick"] = "Ese nick ya está registrado.";
	}
	if (!$errores) {
		try {
			if (!$acl->anadirUsuario($nombre, $nick, $contrasena, $rol)) {
				throw new RuntimeException(
					"No se ha podido crear el usuario en la ACL.",
				);
			}
			$codigo = $acl->getCodUsuario($nick);
			if ($codigo === false) {
				throw new RuntimeException(
					"No se ha podido encontrar el usuario creado.",
				);
			}
			header("Location: verUsuario.php?id=" . $codigo);
			exit();
		} catch (RuntimeException $e) {
			error_log("Error al crear usuario: " . $e->getMessage());
			$errores["general"] = "No se ha podido crear el usuario.";
		}
	}
}

usuariosIniciarPagina("Nuevo usuario");
?>
<h2>Añadir usuario</h2>
<?php if (isset($errores["general"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["general"],
) ?></p><?php } ?>
<?php if (
	!$roles
) { ?><p class="error">No hay roles disponibles. Ejecuta primero el script de inicialización de la ACL.</p><?php } ?>
<form method="post">
    <input type="hidden" name="token" value="<?= usuariosEscapar(
    	usuariosToken(),
    ) ?>">
    <?php usuariosCampos($nick, $nombre, $rol, $roles, $errores, true); ?>
    <label for="contrasena">Contraseña</label>
    <input id="contrasena" name="contrasena" type="password" required>
    <label for="confirmar">Confirmar contraseña</label>
    <input id="confirmar" name="confirmar_contrasena" type="password" required>
    <?php if (
    	isset($errores["contrasena"])
    ) { ?><p class="error"><?= usuariosEscapar(
	$errores["contrasena"],
) ?></p><?php } ?>
    <p><button class="boton" type="submit">Guardar</button> <a href="index.php">Cancelar</a></p>
</form>
<?php usuariosCerrarPagina(); ?>
