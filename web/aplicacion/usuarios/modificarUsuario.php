<?php
require_once __DIR__ . "/funciones.php";
usuariosRequerirPermisos(true);

$usuario = usuariosDesdeParametro();
$acl = usuariosAcl();
$roles = $acl->dameRoles();
$nombre = $usuario["nombre"];
$rol = $usuario["rol"];
$errores = [];
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	usuariosComprobarToken();
	$nombre = usuariosTexto($_POST["nombre"] ?? "");
	$rol = filter_var($_POST["rol"] ?? null, FILTER_VALIDATE_INT) ?: 0;
	$contrasena = is_string($_POST["contrasena"] ?? null)
		? $_POST["contrasena"]
		: "";
	$confirmar = is_string($_POST["confirmar_contrasena"] ?? null)
		? $_POST["confirmar_contrasena"]
		: "";
	$errores = usuariosValidar($usuario["nick"], $nombre, $rol, $roles, false);
	if ($contrasena !== $confirmar) {
		$errores["contrasena"] = "Las contraseñas no coinciden.";
	}
	if (!$errores) {
		// Todas las modificaciones de la ACL se confirman o se deshacen juntas.
		$bd = usuariosConexion();
		$bd->begin_transaction();
		try {
			if (
				!$acl->setNombre($usuario["codigo"], $nombre) ||
				!$acl->setUsuarioRole($usuario["codigo"], $rol) ||
				($contrasena !== "" &&
					!$acl->setContrasenia($usuario["codigo"], $contrasena))
			) {
				throw new RuntimeException(
					"No se ha podido actualizar la ACL.",
				);
			}
			$bd->commit();
			header("Location: verUsuario.php?id=" . $usuario["codigo"]);
			exit();
		} catch (Throwable $e) {
			$bd->rollback();
			error_log("Error al modificar usuario: " . $e->getMessage());
			$errores["general"] = "No se han podido guardar los cambios.";
		}
	}
}

usuariosIniciarPagina("Modificar usuario");
?>
<h2>Modificar usuario</h2>
<?php if (isset($errores["general"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["general"],
) ?></p><?php } ?>
<form method="post">
    <input type="hidden" name="token" value="<?= usuariosEscapar(
    	usuariosToken(),
    ) ?>">
    <?php usuariosCampos(
    	$usuario["nick"],
    	$nombre,
    	$rol,
    	$roles,
    	$errores,
    	false,
    ); ?>
    <fieldset>
        <legend>Cambiar contraseña (opcional)</legend>
        <label for="contrasena">Nueva contraseña</label>
        <input id="contrasena" name="contrasena" type="password">
        <label for="confirmar">Confirmar contraseña</label>
        <input id="confirmar" name="confirmar_contrasena" type="password">
        <?php if (
        	isset($errores["contrasena"])
        ) { ?><p class="error"><?= usuariosEscapar(
	$errores["contrasena"],
) ?></p><?php } ?>
    </fieldset>
    <p><button class="boton" type="submit">Guardar cambios</button>
        <a href="index.php">Cancelar</a> |
        <a href="verUsuario.php?id=<?= $usuario["codigo"] ?>">Ver usuario</a>
    </p>
</form>
<?php usuariosCerrarPagina(); ?>
