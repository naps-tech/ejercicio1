<?php
require_once __DIR__ . '/includes/auth.php';
$db = conectar();

$ventasHoy = $db->query("SELECT COUNT(*) AS cantidad, COALESCE(SUM(total),0) AS monto
                         FROM ventas WHERE DATE(fecha) = CURDATE() AND estado = 'completada'")->fetch();
$totalProductos = $db->query('SELECT COUNT(*) FROM productos WHERE activo = 1')->fetchColumn();
$valorInventario = $db->query('SELECT COALESCE(SUM(stock * precio_compra),0) FROM productos WHERE activo = 1')->fetchColumn();
$bajoStock = $db->query('SELECT codigo, nombre, stock, stock_minimo FROM productos
                         WHERE activo = 1 AND stock <= stock_minimo ORDER BY stock ASC')->fetchAll();
$ultimas = $db->query("SELECT v.id, v.fecha, v.total, v.estado, c.nombre AS cliente
                       FROM ventas v JOIN clientes c ON c.id = v.cliente_id
                       ORDER BY v.fecha DESC LIMIT 5")->fetchAll();

$titulo = 'Inicio';
require __DIR__ . '/includes/header.php';
?>
<h1>Hola, <?= e(usuario_actual()['nombre']) ?> 👋</h1>

<section class="kpis">
    <div class="kpi"><span>Ventas de hoy</span><strong><?= (int)$ventasHoy['cantidad'] ?></strong></div>
    <div class="kpi"><span>Ingresos de hoy</span><strong><?= dinero($ventasHoy['monto']) ?></strong></div>
    <div class="kpi"><span>Productos activos</span><strong><?= (int)$totalProductos ?></strong></div>
    <div class="kpi"><span>Valor del inventario (costo)</span><strong><?= dinero($valorInventario) ?></strong></div>
</section>

<div class="dos-columnas">
    <section class="tarjeta">
        <h2>⚠️ Productos con stock bajo</h2>
        <?php if (!$bajoStock): ?>
            <p>Todo en orden, no hay productos por debajo del mínimo.</p>
        <?php else: ?>
            <table class="tabla">
                <thead><tr><th>Código</th><th>Producto</th><th>Stock</th><th>Mínimo</th></tr></thead>
                <tbody>
                <?php foreach ($bajoStock as $p): ?>
                    <tr class="fila-alerta"><td><?= e($p['codigo']) ?></td><td><?= e($p['nombre']) ?></td>
                        <td><?= (int)$p['stock'] ?></td><td><?= (int)$p['stock_minimo'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
    <section class="tarjeta">
        <h2>🧾 Últimas ventas</h2>
        <table class="tabla">
            <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ultimas as $v): ?>
                <tr class="<?= $v['estado'] === 'anulada' ? 'tachado' : '' ?>">
                    <td><?= (int)$v['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
                    <td><?= e($v['cliente']) ?></td><td><?= dinero($v['total']) ?></td>
                    <td><a href="venta_ver.php?id=<?= (int)$v['id'] ?>">Ver</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
