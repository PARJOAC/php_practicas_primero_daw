<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/funciones.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nick = trim_mb((string) ($_POST['nick'] ?? ''));
    $contrasenia = (string) ($_POST['contrasenia'] ?? '');
    $acl = acl_aplicacion();
    if ($acl->esValido($nick, $contrasenia)) {
        $cod = $acl->getCodUsuario($nick);
        $_SESSION['cod_usuario_acl'] = $cod;
        $_SESSION['cod_acl_usuario'] = $cod;
        $_SESSION['nick'] = mb_strtolower($nick);
        header('Location: /aplicacion/usuarios/index.php');
        exit;
    }
    $error = 'Nick o contraseña incorrectos.';
}

inicioCabecera('Acceso');
finCabecera();
inicioCuerpo('Acceso');
?>
<h2>Identificación</h2>
<?php if ($error !== ''): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
<form method="post">
    <label>Nick<br><input class="for_texto" type="text" name="nick" required></label><br>
    <label>Contraseña<br><input class="for_texto" type="password" name="contrasenia" required></label><br>
    <button class="boton" type="submit">Entrar</button>
</form>
<?php finCuerpo(); ?>
