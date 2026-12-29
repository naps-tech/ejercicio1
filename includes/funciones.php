<?php
/**
 * Funciones de apoyo usadas en todo el sistema.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

/** Escapa texto para mostrarlo en HTML (evita XSS). */
function e($texto): string
{
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}

/** Formatea un número como moneda: Q 1,234.50 */
function dinero($monto): string
{
    return MONEDA . ' ' . number_format((float)$monto, 2);
}

/** Guarda un mensaje para mostrarlo en la siguiente página. */
function flash(string $tipo, string $mensaje): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Token CSRF para proteger formularios POST. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verificar_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Solicitud inválida (token CSRF). Regresa e intenta de nuevo.');
    }
}
