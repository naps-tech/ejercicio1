<?php
/**
 * Productos: el vendedor solo consulta; el administrador crea, edita y desactiva.
 * También muestra el kardex (historial de movimientos) de un producto: productos.php?kardex=ID
 */
require_once __DIR__ . '/includes/auth.php';
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    solo_admin();
    verificar_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['accion'] ?? '') === 'estado') {
        // No borramos productos (tienen ventas asociadas): solo se activan/desactivan
        $db->prepare('UPDATE productos SET activo = 1 - activo WHERE id = ?')->execute([$id]);
        flash('exito', 'Estado del producto actualizado.');
        redirigir('productos.php');
    }

    $codigo       = strtoupper(trim($_POST['codigo'] ?? ''));
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $categoria    = (int)($_POST['categoria_id'] ?? 0);
    $proveedor    = (int)($_POST['proveedor_id'] ?? 0) ?: null;
    $precioCompra = (float)($_POST['precio_compra'] ?? 0);
    $precioVenta  = (float)($_POST['precio_venta'] ?? 0);
    $stockMinimo  = max(0, (int)($_POST['stock_minimo'] ?? 0));

    $errores = [];
    if ($codigo === '' || $nombre === '') $errores[] = 'Código y nombre son obligatorios.';
    if ($categoria === 0)                 $errores[] = 'Selecciona una categoría.';
    if ($precioCompra < 0 || $precioVenta <= 0) $errores[] = 'Los precios deben ser mayores a cero.';
    if ($precioVenta < $precioCompra)     $errores[] = 'El precio de venta no puede ser menor al de compra.';
    if ($errores) {
        flash('error', implode(' ', $errores));
        redirigir('productos.php?editar=' . ($id ?: 'nuevo'));
    }

    try {
        if ($id > 0) {
            // El stock NO se edita aquí: solo cambia con entradas y ventas (así el kardex cuadra)
            $db->prepare('UPDATE productos SET codigo=?, nombre=?, descripcion=?, categoria_id=?, proveedor_id=?,
                          precio_compra=?, precio_venta=?, stock_minimo=? WHERE id=?')
               ->execute([$codigo, $nombre, $descripcion, $categoria, $proveedor, $precioCompra, $precioVenta, $stockMinimo, $id]);
            flash('exito', 'Producto actualizado.');
        } else {
            $db->prepare('INSERT INTO productos (codigo, nombre, descripcion, categoria_id, proveedor_id, precio_compra, precio_venta, stock, stock_minimo)
                          VALUES (?,?,?,?,?,?,?,0,?)')
               ->execute([$codigo, $nombre, $descripcion, $categoria, $proveedor, $precioCompra, $precioVenta, $stockMinimo]);
            flash('exito', 'Producto creado con stock 0. Registra una entrada para agregar existencias.');
        }
    } catch (PDOException $e) {
        flash('error', 'Ya existe un producto con el código ' . $codigo . '.');
    }
    redirigir('productos.php');
}

$categorias  = $db->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
$proveedores = $db->query('SELECT id, nombre FROM proveedores ORDER BY nombre')->fetchAll();

// ¿Mostrar formulario?
$editar = null;
if (isset($_GET['editar']) && es_admin()) {
    $editar = ['id' => 0, 'codigo' => '', 'nombre' => '', 'descripcion' => '', 'categoria_id' => 0, 'proveedor_id' => 0,
               'precio_compra' => '', 'precio_venta' => '', 'stock_minimo' => 5];
    if ((int)$_GET['editar'] > 0) {
        $stmt = $db->prepare('SELECT * FROM productos WHERE id = ?');
        $stmt->execute([(int)$_GET['editar']]);
        $editar = $stmt->fetch() ?: $editar;
    }
}

// ¿Mostrar kardex?
$kardex = null;
if (!empty($_GET['kardex'])) {
    $stmt = $db->prepare('SELECT * FROM productos WHERE id = ?');
    $stmt->execute([(int)$_GET['kardex']]);
    $kardexProducto = $stmt->fetch();
    $stmt = $db->prepare('SELECT m.*, u.usuario FROM movimientos_inventario m JOIN usuarios u ON u.id = m.usuario_id
                          WHERE m.producto_id = ? ORDER BY m.fecha DESC, m.id DESC');
    $stmt->execute([(int)$_GET['kardex']]);
    $kardex = $stmt->fetchAll();
}

$filtroCat = (int)($_GET['categoria'] ?? 0);
$sql = 'SELECT p.*, c.nombre AS categoria, pr.nombre AS proveedor
        FROM productos p
        JOIN categorias c ON c.id = p.categoria_id
        LEFT JOIN proveedores pr ON pr.id = p.proveedor_id';
$params = [];
if ($filtroCat) { $sql .= ' WHERE p.categoria_id = ?'; $params[] = $filtroCat; }
$sql .= ' ORDER BY p.activo DESC, p.nombre';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();

$titulo = 'Productos';
require __DIR__ . '/includes/header.php';
?>
<div class="encabezado">
    <h1>Productos</h1>
    <?php if (es_admin()): ?><a class="btn btn-primario" href="?editar=0">+ Nuevo producto</a><?php endif; ?>
</div>

<?php if ($editar !== null): ?>
<form method="post" class="tarjeta formulario-grid" data-validar>
    <h2 class="ancho-completo"><?= $editar['id'] ? 'Editar' : 'Nuevo' ?> producto</h2>
    <?= csrf_campo() ?>
    <input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
    <label>Código *<input name="codigo" required maxlength="30" value="<?= e($editar['codigo']) ?>"></label>
    <label>Nombre *<input name="nombre" required maxlength="120" value="<?= e($editar['nombre']) ?>"></label>
    <label>Categoría *
        <select name="categoria_id" required>
            <option value="">-- Selecciona --</option>
            <?php foreach ($categorias as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $editar['categoria_id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Proveedor
        <select name="proveedor_id">
            <option value="">-- Ninguno --</option>
            <?php foreach ($proveedores as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $p['id'] == $editar['proveedor_id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Precio de compra *<input type="number" step="0.01" min="0" name="precio_compra" required value="<?= e($editar['precio_compra']) ?>"></label>
    <label>Precio de venta *<input type="number" step="0.01" min="0.01" name="precio_venta" required value="<?= e($editar['precio_venta']) ?>"></label>
    <label>Stock mínimo<input type="number" min="0" name="stock_minimo" value="<?= e($editar['stock_minimo']) ?>"></label>
    <label class="ancho-completo">Descripción<textarea name="descripcion"><?= e($editar['descripcion']) ?></textarea></label>
    <div class="ancho-completo">
        <button class="btn btn-primario">Guardar</button>
        <a class="btn" href="productos.php">Cancelar</a>
    </div>
</form>
<?php endif; ?>

<?php if ($kardex !== null && $kardexProducto): ?>
<section class="tarjeta">
    <h2>Kardex: <?= e($kardexProducto['codigo'] . ' - ' . $kardexProducto['nombre']) ?> (stock actual: <?= (int)$kardexProducto['stock'] ?>)</h2>
    <table class="tabla">
        <thead><tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Referencia</th><th>Usuario</th></tr></thead>
        <tbody>
        <?php foreach ($kardex as $m): ?>
            <tr><td><?= e(date('d/m/Y H:i', strtotime($m['fecha']))) ?></td>
                <td><span class="etiqueta etiqueta-<?= e($m['tipo']) ?>"><?= e($m['tipo']) ?></span></td>
                <td><?= $m['tipo'] === 'salida' ? '-' : '+' ?><?= (int)$m['cantidad'] ?></td>
                <td><?= e($m['referencia']) ?></td><td><?= e($m['usuario']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$kardex): ?><tr><td colspan="5">Sin movimientos.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <a class="btn" href="productos.php">Cerrar kardex</a>
</section>
<?php endif; ?>

<section class="tarjeta">
    <div class="filtros">
        <input type="search" class="buscador" data-tabla="tablaProductos" placeholder="Buscar por código o nombre...">
        <form method="get">
            <select name="categoria" onchange="this.form.submit()">
                <option value="0">Todas las categorías</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $filtroCat ? 'selected' : '' ?>><?= e($c['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <table class="tabla" id="tablaProductos">
        <thead><tr><th>Código</th><th>Nombre</th><th>Categoría</th><th>Proveedor</th><th>P. compra</th><th>P. venta</th><th>Stock</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($productos as $p): ?>
            <tr class="<?= !$p['activo'] ? 'inactivo' : ($p['stock'] <= $p['stock_minimo'] ? 'fila-alerta' : '') ?>">
                <td><?= e($p['codigo']) ?></td><td><?= e($p['nombre']) ?><?= !$p['activo'] ? ' (inactivo)' : '' ?></td>
                <td><?= e($p['categoria']) ?></td><td><?= e($p['proveedor'] ?? '-') ?></td>
                <td><?= dinero($p['precio_compra']) ?></td><td><?= dinero($p['precio_venta']) ?></td>
                <td><?= (int)$p['stock'] ?></td>
                <td class="acciones">
                    <a class="btn btn-sm" href="?kardex=<?= (int)$p['id'] ?>">Kardex</a>
                    <?php if (es_admin()): ?>
                        <a class="btn btn-sm" href="?editar=<?= (int)$p['id'] ?>">Editar</a>
                        <form method="post">
                            <?= csrf_campo() ?><input type="hidden" name="accion" value="estado">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-sm <?= $p['activo'] ? 'btn-peligro' : '' ?>"><?= $p['activo'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
