<?php
require_once __DIR__ . '/includes/funciones.php';
$_SESSION = [];
session_destroy();
session_start();
flash('exito', 'Sesión cerrada correctamente.');
redirigir('index.php');
