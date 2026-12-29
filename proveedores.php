<?php
/** CRUD de proveedores (solo administrador). */
require_once __DIR__ . '/includes/auth.php';
solo_admin();
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['accion'] ?? '') === 'eliminar') {
        try {
            $db->prepare('DELETE FROM proveedores WHERE id = ?')->execute([$id]);
            flash('exito', 'Proveedor eliminado.');
        } catch (PDOException $e) {
            flash('error', 'No se puede eliminar: el proveedor tiene entradas de inventario registradas.');
        }
        redirigir('proveedores.php');
    }

    $datos = [
        trim($_POST['nombre'] ?? ''),
        trim($_POST['nit'] ?? ''),
        trim($_POST['telefono'] ?? ''),
        trim($_POST['correo'] ?? ''),
        trim($_POST['direccion'] ?? ''),
    ];
    if ($datos[0] === '') {
        flash('error', 'El nombre es obligatorio.');
        redirigir('proveedores.php?editar=' . $id);
    }
    if ($datos[3] !== '' && !filter_var($datos[3], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'El correo no es válido.');
        redirigir('proveedores.php?editar=' . $id);
    }
    if ($id > 0) {
        $datos[] = $id;
        $db->prepare('UPDATE proveedores SET nombre=?, nit=?, telefono=?, correo=?, direccion=? WHERE id=?')->execute($datos);
        flash('exito', 'Proveedor actualizado.');
    } else {
        $db->prepare('INSERT INTO proveedores (nombre, nit, telefono, correo, direccion) VALUES (?,?,?,?,?)')->execute($datos);
        flash('exito', 'Proveedor creado.');
    }
    redirigir('proveedores.php');
}

$editar = ['id' => 0, 'nombre' => '', 'nit' => '', 'telefono' => '', 'correo' => '', 'direccion' => ''];
if (!empty($_GET['editar'])) {
    $stmt = $db->prepare('SELECT * FROM proveedores WHERE id = ?');
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: $editar;
}
$proveedores = $db->query('SELECT * FROM proveedores ORDER BY nombre')->fetchAll();

$titulo = 'Proveedores';
require __DIR__ . '/includes/header.php';
?>
<h1>Proveedores</h1>
<div class="dos-columnas">
    <form method="post" class="tarjeta" data-validar>
        <h2><?= $editar['id'] ? 'Editar' : 'Nuevo' ?> proveedor</h2>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
        <label>Nombre *<input name="nombre" required value="<?= e($editar['nombre']) ?>"></label>
        <label>NIT<input name="nit" value="<?= e($editar['nit']) ?>"></label>
        <label>Teléfono<input name="telefono" value="<?= e($editar['telefono']) ?>"></label>
        <label>Correo<input type="email" name="correo" value="<?= e($editar['correo']) ?>"></label>
        <label>Dirección<input name="direccion" value="<?= e($editar['direccion']) ?>"></label>
        <button class="btn btn-primario">Guardar</button>
        <?php if ($editar['id']): ?><a class="btn" href="proveedores.php">Cancelar</a><?php endif; ?>
    </form>
    <section class="tarjeta">
        <h2>Listado</h2>
        <input type="search" class="buscador" data-tabla="tablaProveedores" placeholder="Buscar...">
        <table class="tabla" id="tablaProveedores">
            <thead><tr><th>Nombre</th><th>NIT</th><th>Teléfono</th><th>Correo</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($proveedores as $p): ?>
                <tr>
                    <td><?= e($p['nombre']) ?></td><td><?= e($p['nit']) ?></td><td><?= e($p['telefono']) ?></td><td><?= e($p['correo']) ?></td>
                    <td class="acciones">
                        <a class="btn btn-sm" href="?editar=<?= (int)$p['id'] ?>">Editar</a>
                        <form method="post" data-confirmar="¿Eliminar a <?= e($p['nombre']) ?>?">
                            <?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button class="btn btn-sm btn-peligro">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
