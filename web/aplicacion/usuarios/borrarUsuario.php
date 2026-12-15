<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/funciones.php');
requiere_permiso(2);
requiere_permiso(3);

$cod = filter_var($_GET['cod_usuario'] ?? null, FILTER_VALIDATE_INT);
$bd = conectar_bd();
$usuario = $cod ? usuario_por_codigo($bd, (int) $cod) : false;
if (!$usuario)
    paginaerror('El usuario no existe.');
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar'])) {
    $sentencia = $bd->prepare('UPDATE usuarios SET borrado=1 WHERE cod_usuario=?');
    $sentencia->bind_param('i', $usuario['cod_usuario']);
    $sentencia->execute();
    $sentencia->close();
    $acl = acl_aplicacion();
    $codAcl = $acl->getCodUsuario($usuario['Nick']);
    if ($codAcl !== false)
        $acl->setBorrado($codAcl, true);
    header('Location: index.php');
    exit;
}

inicioCabecera('Borrar usuario');
finCabecera();
inicioCuerpo('Confirmar borrado lógico');
?>
<p>¿Desea borrar lógicamente al usuario <strong><?= htmlspecialchars($usuario['Nick']) ?></strong>
    (<?= htmlspecialchars($usuario['nombre']) ?>)?</p>
<form method="post">
    <button class="boton" type="submit" name="confirmar" value="1">Confirmar borrado</button>
    <a class="boton" href="index.php">Cancelar</a>
</form>
<?php finCuerpo(); ?>
