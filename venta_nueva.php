<?php
/**
 * Registrar una venta.
 * Usa una TRANSACCIÓN: si algo falla (por ejemplo, no hay stock), no se guarda nada.
 */
require_once __DIR__ . '/includes/auth.php';
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $clienteId  = (int)($_POST['cliente_id'] ?? 0);
    $productos  = $_POST['producto_id'] ?? [];
    $cantidades = $_POST['cantidad'] ?? [];

    // 1. Agrupar líneas (si el mismo producto viene dos veces se suman las cantidades)
    $lineas = [];
    foreach ($productos as $i => $pid) {
        $pid = (int)$pid;
        $cant = (int)($cantidades[$i] ?? 0);
        if ($pid > 0 && $cant > 0) {
            $lineas[$pid] = ($lineas[$pid] ?? 0) + $cant;
        }
    }
    if ($clienteId === 0 || !$lineas) {
        flash('error', 'Selecciona un cliente y agrega al menos un producto con cantidad válida.');
        redirigir('venta_nueva.php');
    }

    try {
        $db->beginTransaction();

        // 2. Crear el encabezado de la venta (el total se calcula después)
        $db->prepare('INSERT INTO ventas (cliente_id, usuario_id, total) VALUES (?, ?, 0)')
           ->execute([$clienteId, usuario_actual()['id']]);
        $ventaId = (int)$db->lastInsertId();

        $buscar   = $db->prepare('SELECT id, nombre, precio_venta, stock FROM productos WHERE id = ? AND activo = 1 FOR UPDATE');
        $detalle  = $db->prepare('INSERT INTO detalle_venta (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?)');
        $restar   = $db->prepare('UPDATE productos SET stock = stock - ? WHERE id = ?');
        $kardex   = $db->prepare("INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo, cantidad, referencia) VALUES (?,?, 'salida', ?, ?)");
        $total = 0;

        foreach ($lineas as $pid => $cant) {
            // 3. Leer el producto bloqueando la fila (FOR UPDATE) para que dos ventas simultáneas no vendan el mismo stock
            $buscar->execute([$pid]);
            $prod = $buscar->fetch();
            if (!$prod) {
                throw new RuntimeException('Producto no encontrado o inactivo.');
            }
            if ($prod['stock'] < $cant) {
                throw new RuntimeException("Stock insuficiente para \"{$prod['nombre']}\". Disponible: {$prod['stock']}.");
            }
            // 4. El precio se toma de la BD, NUNCA del formulario (el usuario podría manipularlo)
            $subtotal = round($prod['precio_venta'] * $cant, 2);
            $total += $subtotal;
            $detalle->execute([$ventaId, $pid, $cant, $prod['precio_venta'], $subtotal]);
            $restar->execute([$cant, $pid]);
            $kardex->execute([$pid, usuario_actual()['id'], $cant, 'Venta #' . $ventaId]);
        }

        // 5. Guardar el total y confirmar
        $db->prepare('UPDATE ventas SET total = ? WHERE id = ?')->execute([$total, $ventaId]);
        $db->commit();
        flash('exito', 'Venta #' . $ventaId . ' registrada por ' . dinero($total) . '.');
        redirigir('venta_ver.php?id=' . $ventaId);
    } catch (Throwable $e) {
        $db->rollBack();
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'No se pudo registrar la venta.');
        redirigir('venta_nueva.php');
    }
}

$clientes  = $db->query('SELECT id, nombre, nit FROM clientes ORDER BY id = 1 DESC, nombre')->fetchAll();
$productos = $db->query('SELECT id, codigo, nombre, precio_venta AS precio, stock FROM productos
                         WHERE activo = 1 AND stock > 0 ORDER BY nombre')->fetchAll();

$titulo = 'Nueva venta';
$scripts = ['assets/js/lineas.js'];
require __DIR__ . '/includes/header.php';
?>
<h1>Nueva venta</h1>
<form method="post" class="tarjeta" id="formLineas" data-modo="venta">
    <?= csrf_campo() ?>
    <label>Cliente *
        <select name="cliente_id" required>
            <?php foreach ($clientes as $c): ?>
                <option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?> (NIT: <?= e($c['nit']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>

    <table class="tabla" id="tablaLineas">
        <thead><tr><th>Producto</th><th>Disponible</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
        <tbody></tbody>
        <tfoot><tr><th colspan="4" class="derecha">TOTAL</th><th id="granTotal">Q 0.00</th><th></th></tr></tfoot>
    </table>
    <button type="button" class="btn" id="agregarLinea">+ Agregar producto</button>
    <button type="submit" class="btn btn-primario">Registrar venta</button>
</form>
<!-- Los productos se pasan a JavaScript como JSON -->
<script>const PRODUCTOS = <?= json_encode($productos, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
