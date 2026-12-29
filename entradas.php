<?php
/**
 * Entradas de inventario (compras a proveedores). Solo administrador.
 * Aumentan el stock y registran el movimiento en el kardex.
 */
require_once __DIR__ . '/includes/auth.php';
solo_admin();
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $proveedorId   = (int)($_POST['proveedor_id'] ?? 0);
    $observaciones = trim($_POST['observaciones'] ?? '');
    $productos     = $_POST['producto_id'] ?? [];
    $cantidades    = $_POST['cantidad'] ?? [];
    $costos        = $_POST['costo'] ?? [];

    $lineas = [];
    foreach ($productos as $i => $pid) {
        $cant  = (int)($cantidades[$i] ?? 0);
        $costo = (float)($costos[$i] ?? 0);
        if ((int)$pid > 0 && $cant > 0 && $costo > 0) {
            $lineas[] = ['pid' => (int)$pid, 'cant' => $cant, 'costo' => $costo];
        }
    }
    if ($proveedorId === 0 || !$lineas) {
        flash('error', 'Selecciona un proveedor y agrega productos con cantidad y costo válidos.');
        redirigir('entradas.php');
    }

    try {
        $db->beginTransaction();
        $db->prepare('INSERT INTO entradas (proveedor_id, usuario_id, observaciones) VALUES (?,?,?)')
           ->execute([$proveedorId, usuario_actual()['id'], $observaciones]);
        $entradaId = (int)$db->lastInsertId();

        $detalle = $db->prepare('INSERT INTO detalle_entrada (entrada_id, producto_id, cantidad, costo_unitario, subtotal) VALUES (?,?,?,?,?)');
        $sumar   = $db->prepare('UPDATE productos SET stock = stock + ?, precio_compra = ? WHERE id = ?');
        $kardex  = $db->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia) VALUES (?,?, 'entrada', ?, ?)");
        $total = 0;
        foreach ($lineas as $l) {
            $subtotal = round($l['cant'] * $l['costo'], 2);
            $total += $subtotal;
            $detalle->execute([$entradaId, $l['pid'], $l['cant'], $l['costo'], $subtotal]);
            $sumar->execute([$l['cant'], $l['costo'], $l['pid']]);
            $kardex->execute([$l['pid'], usuario_actual()['id'], $l['cant'], 'Entrada #' . $entradaId]);
        }
        $db->prepare('UPDATE entradas SET total = ? WHERE id = ?')->execute([$total, $entradaId]);
        $db->commit();
        flash('exito', 'Entrada #' . $entradaId . ' registrada. Stock actualizado.');
    } catch (Throwable $e) {
        $db->rollBack();
        flash('error', 'No se pudo registrar la entrada.');
    }
    redirigir('entradas.php');
}

$proveedores = $db->query('SELECT id, nombre FROM proveedores ORDER BY nombre')->fetchAll();
$productos   = $db->query('SELECT id, codigo, nombre, precio_compra AS precio, stock FROM productos WHERE activo = 1 ORDER BY nombre')->fetchAll();
$entradas    = $db->query('SELECT e.*, p.nombre AS proveedor, u.usuario,
                                  (SELECT SUM(cantidad) FROM detalle_entrada d WHERE d.entrada_id = e.id) AS unidades
                           FROM entradas e JOIN proveedores p ON p.id = e.proveedor_id JOIN usuarios u ON u.id = e.usuario_id
                           ORDER BY e.fecha DESC LIMIT 50')->fetchAll();

$titulo = 'Entradas de inventario';
$scripts = ['assets/js/lineas.js'];
require __DIR__ . '/includes/header.php';
?>
<h1>Entradas de inventario</h1>
<form method="post" class="tarjeta" id="formLineas" data-modo="entrada">
    <h2>Nueva entrada</h2>
    <?= csrf_campo() ?>
    <div class="formulario-grid">
        <label>Proveedor *
            <select name="proveedor_id" required>
                <option value="">-- Selecciona --</option>
                <?php foreach ($proveedores as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nombre']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label>Observaciones<input name="observaciones" placeholder="Ej. Factura serie A-1020"></label>
    </div>
    <table class="tabla" id="tablaLineas">
        <thead><tr><th>Producto</th><th>Stock actual</th><th>Costo unitario</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
        <tbody></tbody>
        <tfoot><tr><th colspan="4" class="derecha">TOTAL</th><th id="granTotal">Q 0.00</th><th></th></tr></tfoot>
    </table>
    <button type="button" class="btn" id="agregarLinea">+ Agregar producto</button>
    <button type="submit" class="btn btn-primario">Registrar entrada</button>
</form>

<section class="tarjeta">
    <h2>Historial</h2>
    <table class="tabla">
        <thead><tr><th>#</th><th>Fecha</th><th>Proveedor</th><th>Unidades</th><th>Total</th><th>Usuario</th><th>Observaciones</th></tr></thead>
        <tbody>
        <?php foreach ($entradas as $en): ?>
            <tr><td><?= (int)$en['id'] ?></td><td><?= e(date('d/m/Y H:i', strtotime($en['fecha']))) ?></td><td><?= e($en['proveedor']) ?></td>
                <td><?= (int)$en['unidades'] ?></td><td><?= dinero($en['total']) ?></td><td><?= e($en['usuario']) ?></td><td><?= e($en['observaciones']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$entradas): ?><tr><td colspan="7">Aún no hay entradas registradas.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>
<script>const PRODUCTOS = <?= json_encode($productos, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
