<?php
/** Listado de ventas con filtro por fechas. El administrador puede anular ventas. */
require_once __DIR__ . '/includes/auth.php';
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'anular') {
    solo_admin();
    verificar_csrf();
    $id = (int)$_POST['id'];
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT estado FROM ventas WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() !== 'completada') {
            throw new RuntimeException('La venta no existe o ya fue anulada.');
        }
        // Devolver el stock de cada producto y dejar constancia en el kardex
        $det = $db->prepare('SELECT producto_id, cantidad FROM detalle_venta WHERE venta_id = ?');
        $det->execute([$id]);
        $devolver = $db->prepare('UPDATE productos SET stock = stock + ? WHERE id = ?');
        $kardex   = $db->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia) VALUES (?,?, 'anulacion', ?, ?)");
        foreach ($det->fetchAll() as $d) {
            $devolver->execute([$d['cantidad'], $d['producto_id']]);
            $kardex->execute([$d['producto_id'], usuario_actual()['id'], $d['cantidad'], 'Anulación venta #' . $id]);
        }
        $db->prepare("UPDATE ventas SET estado = 'anulada' WHERE id = ?")->execute([$id]);
        $db->commit();
        flash('exito', 'Venta #' . $id . ' anulada y stock devuelto.');
    } catch (Throwable $e) {
        $db->rollBack();
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo anular la venta.');
    }
    redirigir('ventas.php');
}

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
$stmt = $db->prepare("SELECT v.*, c.nombre AS cliente, u.usuario
                      FROM ventas v JOIN clientes c ON c.id = v.cliente_id JOIN usuarios u ON u.id = v.usuario_id
                      WHERE DATE(v.fecha) BETWEEN ? AND ?
                      ORDER BY v.fecha DESC");
$stmt->execute([$desde, $hasta]);
$ventas = $stmt->fetchAll();
$sumaTotal = array_sum(array_map(fn($v) => $v['estado'] === 'completada' ? $v['total'] : 0, $ventas));

$titulo = 'Ventas';
require __DIR__ . '/includes/header.php';
?>
<div class="encabezado"><h1>Ventas</h1><a class="btn btn-primario" href="venta_nueva.php">+ Nueva venta</a></div>
<section class="tarjeta">
    <form method="get" class="filtros">
        <label>Desde <input type="date" name="desde" value="<?= e($desde) ?>"></label>
        <label>Hasta <input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
        <button class="btn">Filtrar</button>
    </form>
    <table class="tabla">
        <thead><tr><th>#</th><th>Fecha</th><th>Cliente</th><th>Vendedor</th><th>Total</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($ventas as $v): ?>
            <tr class="<?= $v['estado'] === 'anulada' ? 'tachado' : '' ?>">
                <td><?= (int)$v['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
                <td><?= e($v['cliente']) ?></td><td><?= e($v['usuario']) ?></td><td><?= dinero($v['total']) ?></td>
                <td><span class="etiqueta etiqueta-<?= e($v['estado']) ?>"><?= e($v['estado']) ?></span></td>
                <td class="acciones">
                    <a class="btn btn-sm" href="venta_ver.php?id=<?= (int)$v['id'] ?>">Ver</a>
                    <?php if (es_admin() && $v['estado'] === 'completada'): ?>
                        <form method="post" data-confirmar="¿Anular la venta #<?= (int)$v['id'] ?>? Se devolverá el stock.">
                            <?= csrf_campo() ?><input type="hidden" name="accion" value="anular"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                            <button class="btn btn-sm btn-peligro">Anular</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$ventas): ?><tr><td colspan="7">No hay ventas en ese rango de fechas.</td></tr><?php endif; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="derecha">Total vendido (sin anuladas)</th><th><?= dinero($sumaTotal) ?></th><th colspan="2"></th></tr></tfoot>
    </table>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
