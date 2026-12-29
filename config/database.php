<?php
/**
 * Configuración de la conexión a MySQL (XAMPP).
 * En XAMPP el usuario por defecto es "root" y la contraseña está vacía.
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'inventario_ventas');
define('DB_USER', 'root');
define('DB_PASS', '');

define('NOMBRE_NEGOCIO', 'Comercial La Esquina Verde');
define('MONEDA', 'Q');

function conectar(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<h3>Error de conexión a la base de datos</h3><p>' . htmlspecialchars($e->getMessage()) .
                '</p><p>Verifica que MySQL esté iniciado en XAMPP y que importaste <code>database/inventario_ventas.sql</code>.</p>');
        }
    }
    return $pdo;
}
