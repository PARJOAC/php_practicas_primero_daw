<?php
require_once __DIR__ . "/funciones.php";
usuariosRequerirPermisos(true);

$usuario = usuariosDesdeParametro();
$roles = usuariosAcl()->dameRoles();
$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
	usuariosComprobarToken();
	if (isset($_POST["confirmar"])) {
		if (usuariosAcl()->setBorrado($usuario["codigo"], true)) {
			header("Location: index.php");
			exit();
		}
		$error = "No se ha podido borrar el usuario.";
	}
}
usuariosIniciarPagina("Borrar usuario");
?>
<h2>Confirmar borrado</h2>
<?php if ($error !== "") { ?><p class="error"><?= usuariosEscapar(
	$error,
) ?></p><?php } ?>
<p>El usuario se marcará como borrado; no se eliminarán sus datos.</p>
<dl>
    <dt>Nick</dt><dd><?= usuariosEscapar($usuario["nick"]) ?></dd>
    <dt>Nombre</dt><dd><?= usuariosEscapar($usuario["nombre"]) ?></dd>
    <dt>Rol</dt><dd><?= usuariosEscapar(
    	$roles[$usuario["rol"]] ?? "Desconocido",
    ) ?></dd>
    <dt>Borrado</dt><dd><?= $usuario["borrado"] ? "Sí" : "No" ?></dd>
</dl>
<form method="post">
    <input type="hidden" name="token" value="<?= usuariosEscapar(
    	usuariosToken(),
    ) ?>">
    <button class="boton" type="submit" name="confirmar" value="1">Confirmar borrado</button>
    <a href="index.php">Cancelar</a> |
    <a href="verUsuario.php?id=<?= $usuario["codigo"] ?>">Volver a ver</a>
</form>
<?php usuariosCerrarPagina(); ?>
