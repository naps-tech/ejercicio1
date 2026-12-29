<?php
/** Comprobante de venta (se puede imprimir con Ctrl + P). */
require_once __DIR__ . '/includes/auth.php';
$db = conectar();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT v.*, c.nombre AS cliente, c.nit, c.direccion, u.nombre AS vendedor
                      FROM ventas v JOIN clientes c ON c.id = v.cliente_id JOIN usuarios u ON u.id = v.usuario_id
                      WHERE v.id = ?');
$stmt->execute([$id]);
$venta = $stmt->fetch();
if (!$venta) {
    flash('error', 'La venta no existe.');
    redirigir('ventas.php');
}
$stmt = $db->prepare('SELECT d.*, p.codigo, p.nombre FROM detalle_venta d JOIN productos p ON p.id = d.producto_id WHERE d.venta_id = ?');
$stmt->execute([$id]);
$detalle = $stmt->fetchAll();

$titulo = 'Venta #' . $id;
require __DIR__ . '/includes/header.php';
?>
<article class="tarjeta comprobante">
    <header>
        <h1><?= e(NOMBRE_NEGOCIO) ?></h1>
        <p>Comprobante de venta No. <b><?= str_pad((string)$id, 6, '0', STR_PAD_LEFT) ?></b>
            <?= $venta['estado'] === 'anulada' ? '<span class="etiqueta etiqueta-anulada">ANULADA</span>' : '' ?></p>
        <p>Fecha: <?= e(date('d/m/Y H:i', strtotime($venta['fecha']))) ?> · Atendió: <?= e($venta['vendedor']) ?></p>
        <p>Cliente: <b><?= e($venta['cliente']) ?></b> · NIT: <?= e($venta['nit']) ?> · <?= e($venta['direccion']) ?></p>
    </header>
    <table class="tabla">
        <thead><tr><th>Código</th><th>Descripción</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detalle as $d): ?>
            <tr><td><?= e($d['codigo']) ?></td><td><?= e($d['nombre']) ?></td><td><?= (int)$d['cantidad'] ?></td>
                <td><?= dinero($d['precio_unitario']) ?></td><td><?= dinero($d['subtotal']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="4" class="derecha">TOTAL</th><th><?= dinero($venta['total']) ?></th></tr></tfoot>
    </table>
    <p class="no-imprimir">
        <button class="btn btn-primario" onclick="window.print()">🖨️ Imprimir</button>
        <a class="btn" href="ventas.php">Volver</a>
    </p>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
