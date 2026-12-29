<?php
/**
 * Incluir al inicio de cada página protegida.
 */
require_once __DIR__ . '/funciones.php';

if (empty($_SESSION['usuario'])) {
    flash('error', 'Debes iniciar sesión.');
    redirigir('index.php');
}

function usuario_actual(): array
{
    return $_SESSION['usuario'];
}

function es_admin(): bool
{
    return ($_SESSION['usuario']['rol'] ?? '') === 'admin';
}

/** Detiene la página si el usuario no es administrador. */
function solo_admin(): void
{
    if (!es_admin()) {
        flash('error', 'No tienes permiso para entrar a esa sección.');
        redirigir('dashboard.php');
    }
}
