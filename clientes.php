<?php
/** CRUD de clientes (administrador y vendedor). */
require_once __DIR__ . '/includes/auth.php';
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['accion'] ?? '') === 'eliminar') {
        if (!es_admin()) {
            flash('error', 'Solo el administrador puede eliminar clientes.');
            redirigir('clientes.php');
        }
        if ($id === 1) {
            flash('error', 'El cliente "Consumidor Final" no se puede eliminar.');
            redirigir('clientes.php');
        }
        try {
            $db->prepare('DELETE FROM clientes WHERE id = ?')->execute([$id]);
            flash('exito', 'Cliente eliminado.');
        } catch (PDOException $e) {
            flash('error', 'No se puede eliminar: el cliente tiene ventas registradas.');
        }
        redirigir('clientes.php');
    }

    $datos = [
        trim($_POST['nombre'] ?? ''),
        (trim($_POST['nit'] ?? '') ?: 'CF'),
        trim($_POST['telefono'] ?? ''),
        trim($_POST['correo'] ?? ''),
        trim($_POST['direccion'] ?? ''),
    ];
    if ($datos[0] === '') {
        flash('error', 'El nombre es obligatorio.');
        redirigir('clientes.php?editar=' . $id);
    }
    if ($datos[3] !== '' && !filter_var($datos[3], FILTER_VALIDATE_EMAIL)) {
        flash('error', 'El correo no es válido.');
        redirigir('clientes.php?editar=' . $id);
    }
    if ($id > 0) {
        $datos[] = $id;
        $db->prepare('UPDATE clientes SET nombre=?, nit=?, telefono=?, correo=?, direccion=? WHERE id=?')->execute($datos);
        flash('exito', 'Cliente actualizado.');
    } else {
        $db->prepare('INSERT INTO clientes (nombre, nit, telefono, correo, direccion) VALUES (?,?,?,?,?)')->execute($datos);
        flash('exito', 'Cliente creado.');
    }
    redirigir('clientes.php');
}

$editar = ['id' => 0, 'nombre' => '', 'nit' => 'CF', 'telefono' => '', 'correo' => '', 'direccion' => ''];
if (!empty($_GET['editar'])) {
    $stmt = $db->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: $editar;
}
$clientes = $db->query('SELECT * FROM clientes ORDER BY nombre')->fetchAll();

$titulo = 'Clientes';
require __DIR__ . '/includes/header.php';
?>
<h1>Clientes</h1>
<div class="dos-columnas">
    <form method="post" class="tarjeta" data-validar>
        <h2><?= $editar['id'] ? 'Editar' : 'Nuevo' ?> cliente</h2>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
        <label>Nombre *<input name="nombre" required value="<?= e($editar['nombre']) ?>"></label>
        <label>NIT<input name="nit" value="<?= e($editar['nit']) ?>"></label>
        <label>Teléfono<input name="telefono" value="<?= e($editar['telefono']) ?>"></label>
        <label>Correo<input type="email" name="correo" value="<?= e($editar['correo']) ?>"></label>
        <label>Dirección<input name="direccion" value="<?= e($editar['direccion']) ?>"></label>
        <button class="btn btn-primario">Guardar</button>
        <?php if ($editar['id']): ?><a class="btn" href="clientes.php">Cancelar</a><?php endif; ?>
    </form>
    <section class="tarjeta">
        <h2>Listado</h2>
        <input type="search" class="buscador" data-tabla="tablaClientes" placeholder="Buscar...">
        <table class="tabla" id="tablaClientes">
            <thead><tr><th>Nombre</th><th>NIT</th><th>Teléfono</th><th>Correo</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($clientes as $p): ?>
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
