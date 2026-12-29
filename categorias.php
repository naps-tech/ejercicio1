<?php
/**
 * CRUD de categorías (solo administrador).
 * Un solo archivo maneja: listar, mostrar formulario, guardar y eliminar.
 */
require_once __DIR__ . '/includes/auth.php';
solo_admin();
$db = conectar();

// ----- Guardar (crear o editar) y eliminar: siempre por POST -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $accion = $_POST['accion'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);

    if ($accion === 'eliminar') {
        try {
            $db->prepare('DELETE FROM categorias WHERE id = ?')->execute([$id]);
            flash('exito', 'Categoría eliminada.');
        } catch (PDOException $e) {
            // Error 1451: la categoría tiene productos relacionados (llave foránea)
            flash('error', 'No se puede eliminar: hay productos que usan esta categoría.');
        }
        redirigir('categorias.php');
    }

    $nombre      = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    if ($nombre === '') {
        flash('error', 'El nombre es obligatorio.');
        redirigir('categorias.php?editar=' . $id);
    }
    try {
        if ($id > 0) {
            $db->prepare('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?')
               ->execute([$nombre, $descripcion, $id]);
            flash('exito', 'Categoría actualizada.');
        } else {
            $db->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)')
               ->execute([$nombre, $descripcion]);
            flash('exito', 'Categoría creada.');
        }
    } catch (PDOException $e) {
        flash('error', 'Ya existe una categoría con ese nombre.');
    }
    redirigir('categorias.php');
}

// ----- Datos para la vista -----
$editar = ['id' => 0, 'nombre' => '', 'descripcion' => ''];
if (isset($_GET['editar']) && (int)$_GET['editar'] > 0) {
    $stmt = $db->prepare('SELECT * FROM categorias WHERE id = ?');
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: $editar;
}
$categorias = $db->query('SELECT c.*, (SELECT COUNT(*) FROM productos p WHERE p.categoria_id = c.id) AS total_productos
                          FROM categorias c ORDER BY c.nombre')->fetchAll();

$titulo = 'Categorías';
require __DIR__ . '/includes/header.php';
?>
<h1>Categorías</h1>
<div class="dos-columnas">
    <form method="post" class="tarjeta" data-validar>
        <h2><?= $editar['id'] ? 'Editar' : 'Nueva' ?> categoría</h2>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
        <label>Nombre *<input name="nombre" required maxlength="80" value="<?= e($editar['nombre']) ?>"></label>
        <label>Descripción<textarea name="descripcion" maxlength="255"><?= e($editar['descripcion']) ?></textarea></label>
        <button class="btn btn-primario">Guardar</button>
        <?php if ($editar['id']): ?><a class="btn" href="categorias.php">Cancelar</a><?php endif; ?>
    </form>
    <section class="tarjeta">
        <h2>Listado</h2>
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Descripción</th><th>Productos</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($categorias as $c): ?>
                <tr>
                    <td><?= e($c['nombre']) ?></td><td><?= e($c['descripcion']) ?></td><td><?= (int)$c['total_productos'] ?></td>
                    <td class="acciones">
                        <a class="btn btn-sm" href="?editar=<?= (int)$c['id'] ?>">Editar</a>
                        <form method="post" data-confirmar="¿Eliminar la categoría <?= e($c['nombre']) ?>?">
                            <?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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
