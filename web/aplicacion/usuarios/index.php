<?php
require_once __DIR__ . "/funciones.php";
usuariosRequerirPermisos();

$acl = usuariosAcl();
$roles = $acl->dameRoles();
$filtro = usuariosTexto($_GET["nick"] ?? "");
$borrado = usuariosTexto($_GET["borrado"] ?? "");
$orden = usuariosTexto($_GET["orden"] ?? "nick");
if (!in_array($borrado, ["", "0", "1"], true)) {
	$borrado = "";
}
if (!in_array($orden, ["nick", "nombre"], true)) {
	$orden = "nick";
}
$usuarios = [];
foreach ($acl->dameUsuarios() as $codigo => $nick) {
	if ($filtro !== "" && mb_stripos($nick, $filtro) === false) {
		continue;
	}
	$usuario = usuariosObtener($codigo);
	if (
		$usuario !== false &&
		($borrado === "" || (int) $usuario["borrado"] === (int) $borrado)
	) {
		$usuarios[] = $usuario;
	}
}
usort($usuarios, function ($a, $b) use ($orden) {
	return strcasecmp($a[$orden], $b[$orden]);
});
$puedeEditar = $acl->getPermiso((int) $_SESSION["cod_acl_usuario"], 3);

usuariosIniciarPagina("Usuarios");
?>
<h2>Usuarios</h2>
<p><a href="logout.php">Cerrar sesión</a>
    <?php if (
    	$puedeEditar
    ) { ?> | <a class="boton" href="nuevoUsuario.php">Añadir usuario</a><?php } ?>
</p>
<form method="get">
    <label for="nick">Nick</label>
    <input id="nick" name="nick" value="<?= usuariosEscapar($filtro) ?>">
    <label for="borrado">Borrado</label>
    <select id="borrado" name="borrado">
        <option value="" <?= $borrado === "" ? "selected" : "" ?>>Todos</option>
        <option value="0" <?= $borrado === "0" ? "selected" : "" ?>>No</option>
        <option value="1" <?= $borrado === "1" ? "selected" : "" ?>>Sí</option>
    </select>
    <label for="orden">Ordenar por</label>
    <select id="orden" name="orden">
        <option value="nick" <?= $orden === "nick"
        	? "selected"
        	: "" ?>>Nick</option>
        <option value="nombre" <?= $orden === "nombre"
        	? "selected"
        	: "" ?>>Nombre</option>
    </select>
    <button type="submit">Filtrar</button>
</form>
<table class="tabla">
    <thead><tr><th>Nick</th><th>Nombre</th><th>Rol</th><th>Borrado</th><th>Operaciones</th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $usuario) { ?>
        <tr>
            <td><?= usuariosEscapar($usuario["nick"]) ?></td>
            <td><?= usuariosEscapar($usuario["nombre"]) ?></td>
            <td><?= usuariosEscapar(
            	$roles[$usuario["rol"]] ?? "Desconocido",
            ) ?></td>
            <td><?= $usuario["borrado"] ? "Sí" : "No" ?></td>
            <td>
                <a href="verUsuario.php?id=<?= $usuario["codigo"] ?>">Ver</a>
                <?php if ($puedeEditar) { ?>
                    | <a href="modificarUsuario.php?id=<?= $usuario[
                    	"codigo"
                    ] ?>">Modificar</a>
                    | <a href="borrarUsuario.php?id=<?= $usuario[
                    	"codigo"
                    ] ?>">Borrar</a>
                <?php } ?>
            </td>
        </tr>
    <?php } ?>
    <?php if (
    	!$usuarios
    ) { ?><tr><td colspan="5">No hay usuarios que mostrar.</td></tr><?php } ?>
    </tbody>
</table>
<?php usuariosCerrarPagina(); ?>
