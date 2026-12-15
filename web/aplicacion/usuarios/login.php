<?php
require_once __DIR__ . "/funciones.php";
usuariosIniciarSesion();

$acl = usuariosAcl();
$primerAcceso = !$acl->dameUsuarios();
$errores = [];
$nick = "";
$nombre = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	usuariosComprobarToken();
	$nick = mb_strtolower(usuariosTexto($_POST["nick"] ?? ""));
	$contrasena = is_string($_POST["contrasena"] ?? null)
		? $_POST["contrasena"]
		: "";
	$inicializar = ($_POST["accion"] ?? "") === "inicializar";

	if ($inicializar) {
		if (!$primerAcceso) {
			http_response_code(403);
			exit("La configuración inicial ya se ha completado.");
		}
		$nombre = usuariosTexto($_POST["nombre"] ?? "");
		$confirmar = is_string($_POST["confirmar_contrasena"] ?? null)
			? $_POST["confirmar_contrasena"]
			: "";
		$errores = usuariosValidarDatosPersonales($nick, $nombre, true);
		if ($contrasena === "") {
			$errores["contrasena"] = "La contraseña es obligatoria.";
		} elseif ($contrasena !== $confirmar) {
			$errores["contrasena"] = "Las contraseñas no coinciden.";
		}

		if (!$errores) {
			$bd = usuariosConexion();
			$nombreBloqueo = "acl_inicio_" . hash("sha256", $basedatosBd);
			$nombreBloqueo = substr($nombreBloqueo, 0, 64);
			$bloqueo = $bd->prepare("SELECT GET_LOCK(?, 5)");
			$bloqueo->bind_param("s", $nombreBloqueo);
			$bloqueo->execute();
			$bloqueo->bind_result($obtenido);
			$bloqueo->fetch();
			$bloqueo->close();
			if ((int) $obtenido !== 1) {
				$errores["general"] =
					"No se ha podido iniciar la configuración. Inténtalo de nuevo.";
			} else {
				try {
					// El bloqueo evita que dos visitantes creen administradores a la vez.
					$bd->begin_transaction();
					if ($acl->dameUsuarios()) {
						$bd->rollback();
						$primerAcceso = false;
						$errores["general"] =
							"La configuración inicial ya se ha completado. Inicia sesión.";
					} else {
						$rolAdmin = $acl->getCodRole("Administrador");
						if ($rolAdmin === false) {
							if (
								!$acl->anadirRole("Administrador", [
									2 => true,
									3 => true,
								])
							) {
								throw new RuntimeException(
									"No se ha podido crear el rol Administrador.",
								);
							}
							$rolAdmin = $acl->getCodRole("Administrador");
						}
						if (
							$rolAdmin === false ||
							!$acl->getPermisoRole($rolAdmin, 2) ||
							!$acl->getPermisoRole($rolAdmin, 3)
						) {
							throw new RuntimeException(
								"El rol Administrador no tiene los permisos 2 y 3.",
							);
						}
						if (
							$acl->getCodRole("Consulta") === false &&
							!$acl->anadirRole("Consulta", [2 => true])
						) {
							throw new RuntimeException(
								"No se ha podido crear el rol Consulta.",
							);
						}
						if (
							!$acl->anadirUsuario(
								$nombre,
								$nick,
								$contrasena,
								$rolAdmin,
							)
						) {
							throw new RuntimeException(
								"No se ha podido crear el administrador.",
							);
						}
						$codigo = $acl->getCodUsuario($nick);
						if ($codigo === false) {
							throw new RuntimeException(
								"No se ha podido encontrar el administrador creado.",
							);
						}
						$bd->commit();
						session_regenerate_id(true);
						$_SESSION["cod_acl_usuario"] = $codigo;
						header("Location: index.php");
					}
				} catch (Throwable $e) {
					$bd->rollback();
					error_log(
						"Error al inicializar la ACL: " . $e->getMessage(),
					);
					$errores["general"] =
						"No se ha podido crear el administrador. Revisa la configuración de la ACL.";
				} finally {
					$liberar = $bd->prepare("SELECT RELEASE_LOCK(?)");
					$liberar->bind_param("s", $nombreBloqueo);
					$liberar->execute();
					$liberar->close();
				}
				if (isset($_SESSION["cod_acl_usuario"]) && !$errores) {
					exit();
				}
			}
		}
	} elseif (
		!$primerAcceso &&
		$nick !== "" &&
		$contrasena !== "" &&
		$acl->esValido($nick, $contrasena)
	) {
		$codigo = $acl->getCodUsuario($nick);
		if ($codigo !== false) {
			session_regenerate_id(true);
			$_SESSION["cod_acl_usuario"] = $codigo;
			header("Location: index.php");
			exit();
		}
		$errores["general"] = "No se ha podido iniciar sesión.";
	} else {
		$errores["general"] = $primerAcceso
			? "Completa primero la configuración inicial."
			: "El nick o la contraseña no son correctos.";
	}
}

usuariosIniciarPagina("Acceso a usuarios");
?>
<h2><?= $primerAcceso ? "Crear primer administrador" : "Iniciar sesión" ?></h2>
<?php if (isset($errores["general"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["general"],
) ?></p><?php } ?>
<?php if (
	$primerAcceso
) { ?><p>El primer visitante puede configurar el administrador. Completa este formulario antes de publicar la aplicación.</p><?php } ?>
<form method="post">
    <input type="hidden" name="token" value="<?= usuariosEscapar(
    	usuariosToken(),
    ) ?>">
    <?php if (
    	$primerAcceso
    ) { ?><input type="hidden" name="accion" value="inicializar"><?php } ?>
    <label for="nick">Nick</label>
    <input id="nick" name="nick" type="text" maxlength="50" required
        value="<?= usuariosEscapar($nick) ?>">
    <?php if (isset($errores["nick"])) { ?><p class="error"><?= usuariosEscapar(
	$errores["nick"],
) ?></p><?php } ?>
    <?php if ($primerAcceso) { ?>
        <label for="nombre">Nombre</label>
        <input id="nombre" name="nombre" type="text" maxlength="50" value="<?= usuariosEscapar(
        	$nombre,
        ) ?>">
        <?php if (
        	isset($errores["nombre"])
        ) { ?><p class="error"><?= usuariosEscapar(
	$errores["nombre"],
) ?></p><?php } ?>
    <?php } ?>
    <label for="contrasena">Contraseña</label>
    <input id="contrasena" name="contrasena" type="password" required>
    <?php if ($primerAcceso) { ?>
        <label for="confirmar">Confirmar contraseña</label>
        <input id="confirmar" name="confirmar_contrasena" type="password" required>
        <?php if (
        	isset($errores["contrasena"])
        ) { ?><p class="error"><?= usuariosEscapar(
	$errores["contrasena"],
) ?></p><?php } ?>
    <?php } ?>
    <button class="boton" type="submit"><?= $primerAcceso
    	? "Crear administrador"
    	: "Entrar" ?></button>
</form>
<?php usuariosCerrarPagina(); ?>
