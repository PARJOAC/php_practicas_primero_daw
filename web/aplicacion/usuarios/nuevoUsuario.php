<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/funciones.php');
requiere_permiso(2);
requiere_permiso(3);

$bd = conectar_bd();
$acl = acl_aplicacion();
$roles = $acl->dameRoles();
$datos = [
    'nick' => '',
    'nombre' => '',
    'nif' => '',
    'direccion' => '',
    'poblacion' => '',
    'provincia' => '',
    'CP' => '00000',
    'fecha_nacimiento' => '',
    'cod_role' => '',
    'contrasenia' => '',
    'confirmar' => ''
];
$errores = [];
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = array_merge($datos, $_POST);
    $datos = validar_usuario($datos, true, $errores);
    if ($datos['nick'] !== '' && $acl->existeUsuario($datos['nick']))
        $errores['nick'] = 'Ese Nick ya existe en la ACL.';
    $comprobacion = $bd->prepare('SELECT cod_usuario FROM usuarios WHERE Nick=?');
    $comprobacion->bind_param('s', $datos['nick']);
    $comprobacion->execute();
    if ($comprobacion->get_result()->num_rows)
        $errores['nick'] = 'Ese Nick ya existe en la tabla usuarios.';
    $comprobacion->close();
    if (!isset($roles[(int) $datos['cod_role']]))
        $errores['cod_role'] = 'El role seleccionado no existe.';

    if (!$errores) {
        try {
            $foto = subir_foto($_FILES['foto'] ?? [], 'default.jpg');
            $bd->begin_transaction();
            $sentencia = $bd->prepare(
                'INSERT INTO usuarios (Nick,nombre,nif,direccion,poblacion,provincia,CP,fecha_nacimiento,borrado,foto)
                 VALUES (?,?,?,?,?,?,?,?,0,?)'
            );
            $fecha = $datos['fecha_nacimiento'] !== '' ? $datos['fecha_nacimiento'] : null;
            $sentencia->bind_param(
                'sssssssss',
                $datos['nick'],
                $datos['nombre'],
                $datos['nif'],
                $datos['direccion'],
                $datos['poblacion'],
                $datos['provincia'],
                $datos['CP'],
                $fecha,
                $foto
            );
            $sentencia->execute();
            $codUsuarioTabla = $bd->insert_id;
            $sentencia->close();

            if (!$acl->anadirUsuario($datos['nombre'], $datos['nick'], $datos['contrasenia'], (int) $datos['cod_role'])) {
                throw new RuntimeException('No se ha podido crear el usuario en la ACL.');
            }
            $codAcl = $acl->getCodUsuario($datos['nick']);
            if ($codAcl === false)
                throw new RuntimeException('No se ha podido localizar el usuario creado.');
            $bd->commit();
            header('Location: verUsuario.php?cod_usuario=' . $codUsuarioTabla);
            exit;
        } catch (Throwable $e) {
            if ($bd->errno)
                $bd->rollback();
            $mensaje = $e->getMessage();
        }
    }
}

inicioCabecera('Nuevo usuario');
finCabecera();
inicioCuerpo('Nuevo usuario');
?>
<p><a href="index.php">Volver al listado</a></p>
<?php if ($mensaje): ?>
    <p class="error"><?= htmlspecialchars($mensaje) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
    <?php
    function campo(string $nombre, string $texto, array $datos, array $errores, string $tipo = 'text', bool $requerido = false): void
    {
        echo '<label>' . $texto . '<br><input class="for_texto" type="' . $tipo . '" name="' . $nombre . '"';
        echo ' value="' . htmlspecialchars($datos[$nombre] ?? '') . '"' . ($requerido ? ' required' : '') . '></label>';
        if (isset($errores[$nombre]))
            echo '<p class="error">' . htmlspecialchars($errores[$nombre]) . '</p>';
    }
    campo('nick', 'Nick', $datos, $errores, 'text', true);
    campo('nombre', 'Nombre', $datos, $errores, 'text', true);
    campo('nif', 'NIF', $datos, $errores);
    campo('direccion', 'Dirección', $datos, $errores);
    campo('poblacion', 'Población', $datos, $errores);
    campo('provincia', 'Provincia', $datos, $errores);
    campo('CP', 'Código postal', $datos, $errores, 'text', true);
    campo('fecha_nacimiento', 'Fecha de nacimiento', $datos, $errores, 'date');
    ?>
    <label>Contraseña<br><input class="for_texto" type="password" name="contrasenia" minlength="6" required></label>
    <?php if (isset($errores['contrasenia']))
        echo '<p class="error">' . htmlspecialchars($errores['contrasenia']) . '</p>'; ?>
    <label>Confirmar contraseña<br><input class="for_texto" type="password" name="confirmar" minlength="6"
            required></label>
    <?php if (isset($errores['confirmar']))
        echo '<p class="error">' . htmlspecialchars($errores['confirmar']) . '</p>'; ?>
    <label>Role<br><select class="for_texto" name="cod_role" required>
            <option value="">Seleccionar</option>
            <?php foreach ($roles as $cod => $nombre): ?>
                <option value="<?= (int) $cod ?>" <?= (int) $datos['cod_role'] === $cod ? 'selected' : '' ?>>
                    <?= htmlspecialchars($nombre) ?></option><?php endforeach; ?>
        </select></label>
    <?php if (isset($errores['cod_role']))
        echo '<p class="error">' . htmlspecialchars($errores['cod_role']) . '</p>'; ?>
    <label>Fotografía<br><input type="file" name="foto" accept="image/jpeg,image/png,image/gif,image/webp"></label>
    <br><button class="boton" type="submit">Guardar</button>
</form>
<?php finCuerpo(); ?>