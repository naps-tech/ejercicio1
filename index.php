<?php
/** Pantalla de inicio de sesión */
require_once __DIR__ . '/includes/funciones.php';

if (!empty($_SESSION['usuario'])) {
    redirigir('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = conectar()->prepare('SELECT * FROM usuarios WHERE usuario = ? AND activo = 1');
    $stmt->execute([$usuario]);
    $fila = $stmt->fetch();

    if ($fila && password_verify($password, $fila['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'      => $fila['id'],
            'nombre'  => $fila['nombre'],
            'usuario' => $fila['usuario'],
            'rol'     => $fila['rol'],
        ];
        redirigir('dashboard.php');
    }
    $error = 'Usuario o contraseña incorrectos.';
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | <?= e(NOMBRE_NEGOCIO) ?></title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body class="pantalla-login">
<form method="post" class="tarjeta login" id="formLogin" novalidate>
    <h1>🛒 <?= e(NOMBRE_NEGOCIO) ?></h1>
    <p class="sub">Sistema de Inventario y Ventas</p>
    <?php if ($error): ?><div class="alerta alerta-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($flash): ?><div class="alerta alerta-<?= e($flash['tipo']) ?>"><?= e($flash['mensaje']) ?></div><?php endif; ?>
    <?= csrf_campo() ?>
    <label>Usuario
        <input type="text" name="usuario" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>">
    </label>
    <label>Contraseña
        <input type="password" name="password" required>
    </label>
    <button type="submit" class="btn btn-primario">Ingresar</button>
    <p class="ayuda">Prueba: <b>admin</b> / Admin123* · <b>vendedor</b> / Vendedor123*</p>
</form>
<script src="assets/js/app.js"></script>
</body>
</html>
