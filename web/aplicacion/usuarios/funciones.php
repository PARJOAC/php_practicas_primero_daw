<?php
include_once(dirname(__FILE__) . '/../../cabecera.php');
include_once(dirname(__FILE__) . '/../config/acceso_bd.php');

if (session_status() !== PHP_SESSION_ACTIVE)
    session_start();

function acl_aplicacion(): ACLBD
{
    global $servidor, $usuario, $contrasenia, $basedatos;
    return new ACLBD($servidor, $usuario, $contrasenia, $basedatos);
}

function cod_usuario_sesion(): int
{
    foreach (['cod_usuario_acl', 'cod_acl_usuario', 'cod_usuario'] as $clave) {
        if (isset($_SESSION[$clave]))
            return (int) $_SESSION[$clave];
    }
    return 0;
}

function requiere_permiso(int $permiso): void
{
    $cod = cod_usuario_sesion();
    $acl = acl_aplicacion();
    if ($cod < 1 || !$acl->getPermiso($cod, $permiso)) {
        header('Location: /aplicacion/usuarios/login.php');
        exit;
    }
}

function usuario_por_codigo(mysqli $bd, int $cod): array|false
{
    $consulta = $bd->prepare(
        'SELECT cod_usuario,Nick,nombre,nif,direccion,poblacion,provincia,CP,fecha_nacimiento,borrado,foto
         FROM usuarios WHERE cod_usuario=?'
    );
    $consulta->bind_param('i', $cod);
    $consulta->execute();
    $resultado = $consulta->get_result();
    $fila = $resultado->fetch_assoc();
    $consulta->close();
    return $fila ?: false;
}

function validar_usuario(array $datos, bool $nuevo, array &$errores): array
{
    $limpios = [];
    $limpios['nick'] = trim((string) ($datos['nick'] ?? ''));
    $limpios['nombre'] = trim((string) ($datos['nombre'] ?? ''));
    $limpios['nif'] = trim((string) ($datos['nif'] ?? ''));
    $limpios['direccion'] = trim((string) ($datos['direccion'] ?? ''));
    $limpios['poblacion'] = trim((string) ($datos['poblacion'] ?? ''));
    $limpios['provincia'] = trim((string) ($datos['provincia'] ?? ''));
    $limpios['CP'] = trim((string) ($datos['CP'] ?? ''));
    $limpios['fecha_nacimiento'] = trim((string) ($datos['fecha_nacimiento'] ?? ''));
    $limpios['cod_role'] = filter_var($datos['cod_role'] ?? null, FILTER_VALIDATE_INT);
    $limpios['contrasenia'] = (string) ($datos['contrasenia'] ?? '');
    $limpios['confirmar'] = (string) ($datos['confirmar'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_.-]{1,50}$/', $limpios['nick']))
        $errores['nick'] = 'El Nick debe tener 1-50 caracteres válidos.';
    if ($limpios['nombre'] === '' || mb_strlen($limpios['nombre']) > 50)
        $errores['nombre'] = 'El nombre es obligatorio y debe tener 50 caracteres como máximo.';
    if (mb_strlen($limpios['nif']) > 10)
        $errores['nif'] = 'El NIF no puede superar 10 caracteres.';
    if (mb_strlen($limpios['direccion']) > 50)
        $errores['direccion'] = 'La dirección no puede superar 50 caracteres.';
    if (mb_strlen($limpios['poblacion']) > 30)
        $errores['poblacion'] = 'La población no puede superar 30 caracteres.';
    if (mb_strlen($limpios['provincia']) > 30)
        $errores['provincia'] = 'La provincia no puede superar 30 caracteres.';
    if (!preg_match('/^\d{5}$/', $limpios['CP']))
        $errores['CP'] = 'El código postal debe tener exactamente 5 dígitos.';
    if ($limpios['fecha_nacimiento'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpios['fecha_nacimiento'])) {
        $errores['fecha_nacimiento'] = 'La fecha no es válida.';
    }
    if (!$limpios['cod_role'])
        $errores['cod_role'] = 'Debe indicar un role válido.';

    if ($nuevo) {
        if (strlen($limpios['contrasenia']) < 6)
            $errores['contrasenia'] = 'La contraseña debe tener al menos 6 caracteres.';
        if ($limpios['contrasenia'] !== $limpios['confirmar'])
            $errores['confirmar'] = 'Las contraseñas no coinciden.';
    } elseif ($limpios['contrasenia'] !== '' || $limpios['confirmar'] !== '') {
        if (strlen($limpios['contrasenia']) < 6)
            $errores['contrasenia'] = 'La contraseña debe tener al menos 6 caracteres.';
        if ($limpios['contrasenia'] !== $limpios['confirmar'])
            $errores['confirmar'] = 'Las contraseñas no coinciden.';
    }
    return $limpios;
}

function subir_foto(array $archivo, string $fotoActual = 'default.jpg'): string
{
    if (!isset($archivo['error']) || $archivo['error'] === UPLOAD_ERR_NO_FILE)
        return $fotoActual;
    if ($archivo['error'] !== UPLOAD_ERR_OK)
        throw new RuntimeException('Error al subir la fotografía.');
    $tipos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $tipo = mime_content_type($archivo['tmp_name']);
    if (!isset($tipos[$tipo]))
        throw new RuntimeException('La fotografía debe ser JPG, PNG, GIF o WEBP.');
    if ($archivo['size'] > 2 * 1024 * 1024)
        throw new RuntimeException('La fotografía no puede superar 2 MB.');
    $directorio = RUTABASE . '/imagenes/fotos';
    if (!is_dir($directorio))
        mkdir($directorio, 0775, true);
    $nombre = bin2hex(random_bytes(10)) . '.' . $tipos[$tipo];
    if (!move_uploaded_file($archivo['tmp_name'], $directorio . '/' . $nombre))
        throw new RuntimeException('No se ha podido guardar la fotografía.');
    return $nombre;
}
