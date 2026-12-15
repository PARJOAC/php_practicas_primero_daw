<?php
require_once __DIR__ . "/funciones.php";
usuariosRequerirPermisos();

$usuario = usuariosDesdeParametro();
$roles = usuariosAcl()->dameRoles();
$puedeEditar = usuariosAcl()->getPermiso((int) $_SESSION["cod_acl_usuario"], 3);
usuariosIniciarPagina("Ver usuario");
?>
<h2>Datos del usuario</h2>
<dl>
    <dt>Nick</dt><dd><?= usuariosEscapar($usuario["nick"]) ?></dd>
    <dt>Nombre</dt><dd><?= usuariosEscapar($usuario["nombre"]) ?></dd>
    <dt>Rol</dt><dd><?= usuariosEscapar(
    	$roles[$usuario["rol"]] ?? "Desconocido",
    ) ?></dd>
    <dt>Borrado</dt><dd><?= $usuario["borrado"] ? "Sí" : "No" ?></dd>
</dl>
<?php if ($puedeEditar) { ?>
    <p><a href="modificarUsuario.php?id=<?= $usuario[
    	"codigo"
    ] ?>">Modificar</a> |
       <a href="borrarUsuario.php?id=<?= $usuario["codigo"] ?>">Borrar</a></p>
<?php } ?>
<p><a href="index.php">Volver a la lista</a></p>
<?php usuariosCerrarPagina(); ?>
