<?php
include_once(dirname(__FILE__) . "/../../cabecera.php");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

//controlador

//datos basicos

$usuario = getenv("MYSQL_USER");
$contrasenia = getenv("MYSQL_PASSWORD");
$servidor = getenv("MYSQL_SERVIDOR");
$basedatos = getenv("MYSQL_DATABASE");

$puerto = null;
if (strpos($servidor, ":") !== false) {
    list($servidor, $puerto) = explode(":", $servidor, 2);
    $puerto = (int) $puerto;
}

$bd = mysqli_connect($servidor, $usuario, $contrasenia, $basedatos, $puerto);
if (!$bd) {
    paginaerror("No se ha podido conectar a la base de datos");
    exit;
}
$bd->set_charset("utf8");

$mensaje = "";
$nombreBusqueda = "";
$editarId = 0;

if (isset($_POST["guardar"])) {
    $id = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
    $nombre = $_POST["nombre"] ?? "";
    $nombre = is_string($nombre) ? trim($nombre) : "";

    if (!$id || $id < 1) {
        $mensaje = "El identificador de la persona no es válido.";
    } elseif ($nombre === "") {
        $mensaje = "El nombre no puede estar vacío.";
        $editarId = $id;
    } else {
        $actualizar = $bd->prepare("UPDATE personas SET nombre = ? WHERE id_persona = ?");
        $actualizar->bind_param("si", $nombre, $id);
        $actualizar->execute();
        $actualizar->close();
        $mensaje = "Persona modificada correctamente.";
        $editarId = $id;
    }
} elseif (isset($_GET["editar"])) {
    $id = filter_var($_GET["editar"], FILTER_VALIDATE_INT);
    if ($id && $id > 0) {
        $editarId = $id;
    } else {
        $mensaje = "El identificador de la persona no es válido.";
    }
}

if (isset($_POST["f"])) {
    $nombre = $_POST["nombre"] ?? "";
    if (is_string($nombre)) {
        $nombreBusqueda = trim($nombre);
    } else {
        $mensaje = "El criterio de búsqueda no es válido.";
    }
}

$personaEditar = [];
if ($editarId) {
    $consultaEditar = $bd->prepare("SELECT id_persona, nombre FROM personas WHERE id_persona = ?");
    $consultaEditar->bind_param("i", $editarId);
    $consultaEditar->execute();
    $consultaEditar->bind_result($personaId, $personaNombre);
    if ($consultaEditar->fetch()) {
        $personaEditar = [
            "id_persona" => $personaId,
            "nombre" => $personaNombre
        ];
    } else {
        $mensaje = "No se ha encontrado esa persona.";
        $editarId = 0;
    }
    $consultaEditar->close();
}

$filas = [];
if ($nombreBusqueda !== "") {
    $consulta = $bd->prepare(
        "SELECT id_persona, nombre FROM personas WHERE nombre LIKE ? ORDER BY nombre"
    );
    $busqueda = "%" . $nombreBusqueda . "%";
    $consulta->bind_param("s", $busqueda);
    $consulta->execute();
    $consulta->bind_result($idPersona, $nombrePersona);
    while ($consulta->fetch()) {
        $filas[] = ["id_persona" => $idPersona, "nombre" => $nombrePersona];
    }
    $consulta->close();
} else {
    $consulta = $bd->query("SELECT id_persona, nombre FROM personas ORDER BY nombre");
    while ($fila = $consulta->fetch_assoc()) {
        $filas[] = $fila;
    }
    $consulta->free();
}

//dibuja la plantilla de la vista
inicioCabecera("Mi aplicacion");
cabecera();
finCabecera();
inicioCuerpo("BASE datos");
cuerpo($filas, $nombreBusqueda, $personaEditar, $mensaje);  //llamo a la vista
finCuerpo();
// **********************************************************

//vista
function cabecera()
{
?>
    <!-- esto va en el head -->
<?php



}

//vista
function cuerpo(array $f, string $nombreBusqueda, array $personaEditar, string $mensaje)
{
?>
    <br><br>

    <p>Criterios de filtrado</p>
    <br>
    <form method="post">
        nombre:
        <input type="text" name="nombre" value="<?= htmlspecialchars($nombreBusqueda, ENT_QUOTES, "UTF-8") ?>">
        <input type="submit" value="filtrar" name="f">
    </form>
    <?php if ($mensaje !== ""): ?>
        <p><?= htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8") ?></p>
    <?php endif; ?>
    <?php if ($personaEditar): ?>
        <h2>Modificar persona</h2>
        <form method="post">
            <input type="hidden" name="id" value="<?= (int) $personaEditar["id_persona"] ?>">
            <label>
                Nombre:
                <input type="text" name="nombre" required
                    value="<?= htmlspecialchars((string) $personaEditar["nombre"], ENT_QUOTES, "UTF-8") ?>">
            </label>
            <input type="submit" name="guardar" value="Guardar cambios">
        </form>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            foreach ($f as $fila) {
                $id = (int) $fila["id_persona"];
                $nombre = htmlspecialchars((string) $fila["nombre"], ENT_QUOTES, "UTF-8");
                echo "<tr>";
                echo "<td>" . $nombre . "</td>";
                echo "<td><a href=\"?editar=" . $id . "\">Modificar</a></td>";
                echo "</tr>" . PHP_EOL;
            }
            ?>
        </tbody>
    </table>

<?php
}
