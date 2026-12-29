<?php
/** Reportes para el administrador. */
require_once __DIR__ . '/includes/auth.php';
solo_admin();
$db = conectar();

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

// Top 5 productos más vendidos
$stmt = $db->prepare("SELECT p.codigo, p.nombre, SUM(d.cantidad) AS unidades, SUM(d.subtotal) AS ingresos,
                             SUM(d.subtotal - d.cantidad * p.precio_compra) AS ganancia_estimada
                      FROM detalle_venta d
                      JOIN ventas v    ON v.id = d.venta_id AND v.estado = 'completada'
                      JOIN productos p ON p.id = d.producto_id
                      WHERE DATE(v.fecha) BETWEEN ? AND ?
                      GROUP BY p.id, p.codigo, p.nombre
                      ORDER BY unidades DESC LIMIT 5");
$stmt->execute([$desde, $hasta]);
$top = $stmt->fetchAll();

// Ventas por día
$stmt = $db->prepare("SELECT DATE(fecha) AS dia, COUNT(*) AS cantidad, SUM(total) AS monto
                      FROM ventas WHERE estado = 'completada' AND DATE(fecha) BETWEEN ? AND ?
                      GROUP BY DATE(fecha) ORDER BY dia");
$stmt->execute([$desde, $hasta]);
$porDia = $stmt->fetchAll();
$maxDia = max(array_column($porDia, 'monto') ?: [1]);

// Ventas por categoría
$stmt = $db->prepare("SELECT c.nombre, SUM(d.subtotal) AS monto
                      FROM detalle_venta d JOIN ventas v ON v.id = d.venta_id AND v.estado = 'completada'
                      JOIN productos p ON p.id = d.producto_id JOIN categorias c ON c.id = p.categoria_id
                      WHERE DATE(v.fecha) BETWEEN ? AND ?
                      GROUP BY c.id, c.nombre ORDER BY monto DESC");
$stmt->execute([$desde, $hasta]);
$porCategoria = $stmt->fetchAll();

$titulo = 'Reportes';
require __DIR__ . '/includes/header.php';
?>
<h1>Reportes</h1>
<form method="get" class="tarjeta filtros">
    <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
    <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
    <button class="btn">Aplicar</button>
</form>

<section class="tarjeta">
    <h2>Ventas por día</h2>
    <div class="grafica">
        <?php foreach ($porDia as $d): ?>
            <div class="barra-grafica" title="<?= dinero($d['monto']) ?>">
                <div class="relleno" style="height: <?= round($d['monto'] / $maxDia * 100) ?>%"></div>
                <small><?= e(date('d/m', strtotime($d['dia']))) ?></small>
            </div>
        <?php endforeach; ?>
        <?php if (!$porDia): ?><p>Sin datos en el rango.</p><?php endif; ?>
    </div>
</section>

<div class="dos-columnas">
    <section class="tarjeta">
        <h2>Top 5 productos</h2>
        <table class="tabla">
            <thead><tr><th>Producto</th><th>Unidades</th><th>Ingresos</th><th>Ganancia est.</th></tr></thead>
            <tbody>
            <?php foreach ($top as $t): ?>
                <tr><td><?= e($t['codigo'] . ' ' . $t['nombre']) ?></td><td><?= (int)$t['unidades'] ?></td>
                    <td><?= dinero($t['ingresos']) ?></td><td><?= dinero($t['ganancia_estimada']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <section class="tarjeta">
        <h2>Ventas por categoría</h2>
        <table class="tabla">
            <thead><tr><th>Categoría</th><th>Monto</th></tr></thead>
            <tbody>
            <?php foreach ($porCategoria as $c): ?>
                <tr><td><?= e($c['nombre']) ?></td><td><?= dinero($c['monto']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
