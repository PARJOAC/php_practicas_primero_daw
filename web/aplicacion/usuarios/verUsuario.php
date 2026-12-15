<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/funciones.php');
requiere_permiso(2);

$cod = filter_var($_GET['cod_usuario'] ?? null, FILTER_VALIDATE_INT);
$usuario = $cod ? usuario_por_codigo(conectar_bd(), (int) $cod) : false;
if (!$usuario)
    paginaerror('El usuario no existe.');
$codSesion = cod_usuario_sesion();
$puedeEditar = acl_aplicacion()->getPermiso($codSesion, 3);

inicioCabecera('Ver usuario');
finCabecera();
inicioCuerpo('Datos del usuario');
?>
<form>
    <?php foreach ([
        'Nick' => 'Nick',
        'nombre' => 'Nombre',
        'nif' => 'NIF',
        'direccion' => 'Dirección',
        'poblacion' => 'Población',
        'provincia' => 'Provincia',
        'CP' => 'Código postal',
        'fecha_nacimiento' => 'Fecha de nacimiento'
    ] as $campo => $texto): ?>
        <label><?= $texto ?><br><input class="for_texto" type="text"
                value="<?= htmlspecialchars((string) $usuario[$campo]) ?>" readonly></label>
    <?php endforeach; ?>
    <label>Foto<br><img src="/imagenes/fotos/<?= urlencode($usuario['foto']) ?>"
            alt="Foto de <?= htmlspecialchars($usuario['nombre']) ?>" width="120"></label>
</form>
<p>
    <?php if ($puedeEditar): ?>
        <a class="boton" href="modificarUsuario.php?cod_usuario=<?= (int) $usuario['cod_usuario'] ?>">Modificar</a>
        <a class="boton" href="borrarUsuario.php?cod_usuario=<?= (int) $usuario['cod_usuario'] ?>">Borrar</a>
    <?php endif; ?>
    <a class="boton" href="index.php">Volver</a>
</p>
<?php finCuerpo(); ?>