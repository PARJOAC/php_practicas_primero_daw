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

$consulta = mysqli_query($bd, "SELECT * FROM personas");

while ($file = $fila = mysqli_fetch_assoc($consulta)) {
    $fila["enlace"] = "<a href=\abrir.php?id={$fila["id_persona"]}>" .
        "<img src=\"/imagenes/24x24/ver.png\" alt=\"ver\">" .
        "</a>";
}

//dibuja la plantilla de la vista
inicioCabecera("Mi aplicacion");
cabecera();
finCabecera();
inicioCuerpo("BASE datos");
cuerpo($fila);  //llamo a la vista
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
function cuerpo(array $f)
{
?>
    <br><br>

    <table>
        <thead>
            <tr>
                <th>Nombre</th>
                <th>operaciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            foreach ($f as $fila) {
                echo "<tr>";
                echo "<td>" . $fila["nombre"] . "</td>";
                echo "<td>" . $fila["enlace"] . "</td>";
                echo "</tr>".PHP_EOL;
            }
            ?>
        </tbody>
    </table>

<?php
}
