<?php
/** Administración de usuarios del sistema (solo administrador). */
require_once __DIR__ . '/includes/auth.php';
solo_admin();
$db = conectar();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if (($_POST['accion'] ?? '') === 'estado') {
        if ($id === (int)usuario_actual()['id']) {
            flash('error', 'No puedes desactivar tu propio usuario.');
        } else {
            $db->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$id]);
            flash('exito', 'Estado actualizado.');
        }
        redirigir('usuarios.php');
    }

    $nombre   = trim($_POST['nombre'] ?? '');
    $usuario  = trim($_POST['usuario'] ?? '');
    $rol      = in_array($_POST['rol'] ?? '', ['admin', 'vendedor'], true) ? $_POST['rol'] : 'vendedor';
    $password = $_POST['password'] ?? '';

    if ($nombre === '' || $usuario === '' || ($id === 0 && strlen($password) < 8)) {
        flash('error', 'Completa los campos. La contraseña debe tener al menos 8 caracteres.');
        redirigir('usuarios.php?editar=' . $id);
    }
    try {
        if ($id > 0) {
            $db->prepare('UPDATE usuarios SET nombre=?, usuario=?, rol=? WHERE id=?')->execute([$nombre, $usuario, $rol, $id]);
            if ($password !== '') {
                if (strlen($password) < 8) {
                    flash('error', 'La contraseña debe tener al menos 8 caracteres.');
                    redirigir('usuarios.php?editar=' . $id);
                }
                $db->prepare('UPDATE usuarios SET password_hash=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            flash('exito', 'Usuario actualizado.');
        } else {
            $db->prepare('INSERT INTO usuarios (nombre, usuario, password_hash, rol) VALUES (?,?,?,?)')
               ->execute([$nombre, $usuario, password_hash($password, PASSWORD_DEFAULT), $rol]);
            flash('exito', 'Usuario creado.');
        }
    } catch (PDOException $e) {
        flash('error', 'Ese nombre de usuario ya existe.');
    }
    redirigir('usuarios.php');
}

$editar = ['id' => 0, 'nombre' => '', 'usuario' => '', 'rol' => 'vendedor'];
if (!empty($_GET['editar'])) {
    $stmt = $db->prepare('SELECT id, nombre, usuario, rol FROM usuarios WHERE id = ?');
    $stmt->execute([(int)$_GET['editar']]);
    $editar = $stmt->fetch() ?: $editar;
}
$usuarios = $db->query('SELECT id, nombre, usuario, rol, activo, creado_en FROM usuarios ORDER BY nombre')->fetchAll();

$titulo = 'Usuarios';
require __DIR__ . '/includes/header.php';
?>
<h1>Usuarios</h1>
<div class="dos-columnas">
    <form method="post" class="tarjeta" data-validar>
        <h2><?= $editar['id'] ? 'Editar' : 'Nuevo' ?> usuario</h2>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int)$editar['id'] ?>">
        <label>Nombre completo *<input name="nombre" required value="<?= e($editar['nombre']) ?>"></label>
        <label>Usuario *<input name="usuario" required value="<?= e($editar['usuario']) ?>"></label>
        <label>Rol
            <select name="rol">
                <option value="vendedor" <?= $editar['rol'] === 'vendedor' ? 'selected' : '' ?>>Vendedor</option>
                <option value="admin" <?= $editar['rol'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
            </select>
        </label>
        <label>Contraseña <?= $editar['id'] ? '(déjala vacía para no cambiarla)' : '*' ?>
            <input type="password" name="password" minlength="8" <?= $editar['id'] ? '' : 'required' ?>>
        </label>
        <button class="btn btn-primario">Guardar</button>
        <?php if ($editar['id']): ?><a class="btn" href="usuarios.php">Cancelar</a><?php endif; ?>
    </form>
    <section class="tarjeta">
        <h2>Listado</h2>
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr class="<?= $u['activo'] ? '' : 'inactivo' ?>">
                    <td><?= e($u['nombre']) ?></td><td><?= e($u['usuario']) ?></td><td><?= e($u['rol']) ?></td>
                    <td><?= $u['activo'] ? 'Activo' : 'Inactivo' ?></td>
                    <td class="acciones">
                        <a class="btn btn-sm" href="?editar=<?= (int)$u['id'] ?>">Editar</a>
                        <form method="post">
                            <?= csrf_campo() ?><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-sm"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
