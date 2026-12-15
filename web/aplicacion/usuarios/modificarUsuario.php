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
$acl = acl_aplicacion();
$codAcl = $acl->getCodUsuario($usuario['Nick']);
$roles = $acl->dameRoles();
$datos = [
    'nick' => $usuario['Nick'],
    'nombre' => $usuario['nombre'],
    'nif' => $usuario['nif'],
    'direccion' => $usuario['direccion'],
    'poblacion' => $usuario['poblacion'],
    'provincia' => $usuario['provincia'],
    'CP' => $usuario['CP'],
    'fecha_nacimiento' => $usuario['fecha_nacimiento'] ?: '',
    'cod_role' =>
        $codAcl !== false ? $acl->getUsuarioRole($codAcl) : '',
    'contrasenia' => '',
    'confirmar' => ''
];
$errores = [];
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = array_merge($datos, $_POST);
    $datos['nick'] = $usuario['Nick'];
    $datos = validar_usuario($datos, false, $errores);
    if (!isset($roles[(int) $datos['cod_role']]))
        $errores['cod_role'] = 'El role seleccionado no existe.';
    if (!$errores) {
        try {
            $foto = subir_foto($_FILES['foto'] ?? [], $usuario['foto']);
            $fecha = $datos['fecha_nacimiento'] !== '' ? $datos['fecha_nacimiento'] : null;
            $sentencia = $bd->prepare(
                'UPDATE usuarios SET nombre=?,nif=?,direccion=?,poblacion=?,provincia=?,CP=?,fecha_nacimiento=?,foto=? WHERE cod_usuario=?'
            );
            $sentencia->bind_param(
                'ssssssssi',
                $datos['nombre'],
                $datos['nif'],
                $datos['direccion'],
                $datos['poblacion'],
                $datos['provincia'],
                $datos['CP'],
                $fecha,
                $foto,
                (int) $usuario['cod_usuario']
            );
            $sentencia->execute();
            $sentencia->close();
            if ($codAcl !== false) {
                if (!$acl->setNombre($codAcl, $datos['nombre']))
                    throw new RuntimeException('No se ha podido sincronizar el nombre en la ACL.');
                if (!$acl->setUsuarioRole($codAcl, (int) $datos['cod_role']))
                    throw new RuntimeException('No se ha podido cambiar el role.');
                if ($datos['contrasenia'] !== '') {
                    if (!$acl->setContrasenia($codAcl, $datos['contrasenia']))
                        throw new RuntimeException('No se ha podido cambiar la contraseña.');
                }
            } else {
                throw new RuntimeException('No existe el usuario enlazado en la ACL.');
            }
            header('Location: verUsuario.php?cod_usuario=' . (int) $usuario['cod_usuario']);
            exit;
        } catch (Throwable $e) {
            $mensaje = $e->getMessage();
        }
    }
}

inicioCabecera('Modificar usuario');
finCabecera();
inicioCuerpo('Modificar usuario');
?>
<p><a href="index.php">Volver</a> | <a
        href="verUsuario.php?cod_usuario=<?= (int) $usuario['cod_usuario'] ?>">Cancelar</a></p>
<?php if ($mensaje): ?>
    <p class="error"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
    <label>Nick (no se puede cambiar)<br><input class="for_texto" type="text"
            value="<?= htmlspecialchars($datos['nick']) ?>" readonly></label>
    <?php
    function campo_mod(string $nombre, string $texto, array $datos, array $errores, string $tipo = 'text', bool $requerido = false): void
    {
        echo '<label>' . $texto . '<br><input class="for_texto" type="' . $tipo . '" name="' . $nombre . '" value="' . htmlspecialchars((string) ($datos[$nombre] ?? '')) . '"' . ($requerido ? ' required' : '') . '></label>';
        if (isset($errores[$nombre]))
            echo '<p class="error">' . htmlspecialchars($errores[$nombre]) . '</p>';
    }
    campo_mod('nombre', 'Nombre', $datos, $errores, 'text', true);
    campo_mod('nif', 'NIF', $datos, $errores);
    campo_mod('direccion', 'Dirección', $datos, $errores);
    campo_mod('poblacion', 'Población', $datos, $errores);
    campo_mod('provincia', 'Provincia', $datos, $errores);
    campo_mod('CP', 'Código postal', $datos, $errores, 'text', true);
    campo_mod('fecha_nacimiento', 'Fecha de nacimiento', $datos, $errores, 'date');
    ?>
    <label>Nueva contraseña (dejar vacío para no cambiar)<br><input class="for_texto" type="password" name="contrasenia"
            minlength="6"></label>
    <?php if (isset($errores['contrasenia']))
        echo '<p class="error">' . htmlspecialchars($errores['contrasenia']) . '</p>'; ?>
    <label>Confirmar nueva contraseña<br><input class="for_texto" type="password" name="confirmar"></label>
    <?php if (isset($errores['confirmar']))
        echo '<p class="error">' . htmlspecialchars($errores['confirmar']) . '</p>'; ?>
    <label>Role<br><select class="for_texto" name="cod_role" required>
            <?php foreach ($roles as $cod => $nombre): ?>
                <option value="<?= (int) $cod ?>" <?= (int) $datos['cod_role'] === (int) $cod ? 'selected' : '' ?>>
                    <?= htmlspecialchars($nombre) ?>
                </option><?php endforeach; ?>
        </select></label>
    <?php if (isset($errores['cod_role']))
        echo '<p class="error">' . htmlspecialchars($errores['cod_role']) . '</p>'; ?>
    <p>Fotografía actual: <?= htmlspecialchars($usuario['foto']) ?></p>
    <label>Nueva fotografía<br><input type="file" name="foto"
            accept="image/jpeg,image/png,image/gif,image/webp"></label>
    <br><button class="boton" type="submit">Guardar cambios</button>
</form>
<?php finCuerpo(); ?>