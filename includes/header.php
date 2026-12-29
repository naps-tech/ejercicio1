<?php
/** @var string $titulo  definido en cada página antes de incluir este archivo */
$pagina = basename($_SERVER['PHP_SELF']);
function activo(string $archivo, string $pagina): string
{
    return $archivo === $pagina ? 'activo' : '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo ?? 'Sistema') ?> | <?= e(NOMBRE_NEGOCIO) ?></title>
    <link rel="stylesheet" href="assets/css/estilos.css">
</head>
<body>
<header class="barra">
    <div class="marca">🛒 <?= e(NOMBRE_NEGOCIO) ?></div>
    <button class="menu-toggle" id="menuToggle" aria-label="Abrir menú">☰</button>
    <nav id="menu">
        <a class="<?= activo('dashboard.php', $pagina) ?>" href="dashboard.php">Inicio</a>
        <a class="<?= activo('venta_nueva.php', $pagina) ?>" href="venta_nueva.php">Nueva venta</a>
        <a class="<?= activo('ventas.php', $pagina) ?>" href="ventas.php">Ventas</a>
        <a class="<?= activo('productos.php', $pagina) ?>" href="productos.php">Productos</a>
        <a class="<?= activo('clientes.php', $pagina) ?>" href="clientes.php">Clientes</a>
        <?php if (es_admin()): ?>
            <a class="<?= activo('entradas.php', $pagina) ?>" href="entradas.php">Entradas</a>
            <a class="<?= activo('categorias.php', $pagina) ?>" href="categorias.php">Categorías</a>
            <a class="<?= activo('proveedores.php', $pagina) ?>" href="proveedores.php">Proveedores</a>
            <a class="<?= activo('reportes.php', $pagina) ?>" href="reportes.php">Reportes</a>
            <a class="<?= activo('usuarios.php', $pagina) ?>" href="usuarios.php">Usuarios</a>
        <?php endif; ?>
        <a href="logout.php" class="salir">Salir (<?= e(usuario_actual()['usuario']) ?>)</a>
    </nav>
</header>
<main class="contenedor">
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="alerta alerta-<?= e($f['tipo']) ?>"><?= e($f['mensaje']) ?></div>
<?php endif; ?>
