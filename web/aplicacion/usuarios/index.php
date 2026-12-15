<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/funciones.php');
requiere_permiso(2);

$bd = conectar_bd();
$codSesion = cod_usuario_sesion();
$acl = acl_aplicacion();
$puedeEditar = $acl->getPermiso($codSesion, 3);
$nick = trim_mb((string) ($_GET['nick'] ?? ''));
$provincia = trim_mb((string) ($_GET['provincia'] ?? ''));
$borrado = (string) ($_GET['borrado'] ?? '');
$ordenPermitido = [
    'nick' => 'Nick',
    'nombre' => 'nombre',
    'provincia' => 'provincia',
    'poblacion' => 'poblacion',
    'fecha_nacimiento' => 'fecha_nacimiento'
];
$orden = $ordenPermitido[$_GET['orden'] ?? 'nick'] ?? 'Nick';
$sql = 'SELECT cod_usuario,Nick,nombre,nif,direccion,poblacion,provincia,CP,fecha_nacimiento,borrado,foto FROM usuarios WHERE 1=1';
$tipos = '';
$params = [];
if ($nick !== '') {
    $sql .= ' AND Nick LIKE ?';
    $tipos .= 's';
    $params[] = '%' . $nick . '%';
}
if ($provincia !== '') {
    $sql .= ' AND provincia LIKE ?';
    $tipos .= 's';
    $params[] = '%' . $provincia . '%';
}
if ($borrado === '0' || $borrado === '1') {
    $sql .= ' AND borrado=?';
    $tipos .= 'i';
    $params[] = (int) $borrado;
}
$sql .= ' ORDER BY ' . $orden;
$consulta = $bd->prepare($sql);
if ($params)
    $consulta->bind_param($tipos, ...$params);
$consulta->execute();
$filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
$consulta->close();

inicioCabecera('Usuarios');
finCabecera();
inicioCuerpo('Gestión de usuarios');
?>
<form method="get">
    Nick: <input class="for_texto" type="text" name="nick" value="<?= htmlspecialchars($nick) ?>">
    Provincia: <input class="for_texto" type="text" name="provincia" value="<?= htmlspecialchars($provincia) ?>">
    Estado:
    <select name="borrado" class="for_texto">
        <option value="">Todos</option>
        <option value="0" <?= $borrado === '0' ? 'selected' : '' ?>>Activos</option>
        <option value="1" <?= $borrado === '1' ? 'selected' : '' ?>>Borrados</option>
    </select>
    Ordenar:
    <select name="orden" class="for_texto">
        <?php foreach (['nick' => 'Nick', 'nombre' => 'Nombre', 'provincia' => 'Provincia', 'poblacion' => 'Población', 'fecha_nacimiento' => 'Fecha nacimiento'] as $valor => $texto): ?>
            <option value="<?= $valor ?>" <?= ($_GET['orden'] ?? 'nick') === $valor ? 'selected' : '' ?>><?= $texto ?></option>
        <?php endforeach; ?>
    </select>
    <button class="boton" type="submit">Filtrar</button>
</form>
<?php if ($puedeEditar): ?>
    <p><a class="boton" href="/aplicacion/usuarios/nuevoUsuario.php">Añadir usuario</a></p><?php endif; ?>
<table class="tabla">
    <tr>
        <th>Nick</th>
        <th>Nombre</th>
        <th>NIF</th>
        <th>Provincia</th>
        <th>Estado</th>
        <th>Operaciones</th>
    </tr>
    <?php foreach ($filas as $fila): ?>
        <tr>
            <td><?= htmlspecialchars($fila['Nick']) ?></td>
            <td><?= htmlspecialchars($fila['nombre']) ?></td>
            <td><?= htmlspecialchars($fila['nif']) ?></td>
            <td><?= htmlspecialchars($fila['provincia']) ?></td>
            <td><?= $fila['borrado'] ? 'Borrado' : 'Activo' ?></td>
            <td>
                <a href="verUsuario.php?cod_usuario=<?= (int) $fila['cod_usuario'] ?>">Ver</a>
                <?php if ($puedeEditar): ?>
                    | <a href="modificarUsuario.php?cod_usuario=<?= (int) $fila['cod_usuario'] ?>">Modificar</a>
                    | <a href="borrarUsuario.php?cod_usuario=<?= (int) $fila['cod_usuario'] ?>">Borrar</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php finCuerpo(); ?>