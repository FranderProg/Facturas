<?php
/**
 * Configuración de conexión a la base de datos
 * Sistema de Facturación
 */

// Detectar entorno
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

if ($host === 'localhost' || $host === '127.0.0.1') {
    // --- ENTORNO LOCAL (WAMP) ---
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'facturas_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_CHARSET', 'utf8mb4');
    
    // Ruta base local (ej: /Facturas/)
    define('APP_URL', '/Facturas/');

} else {
    // --- ENTORNO PRODUCCIÓN (InfinityFree) ---
    // COMPLETAR ESTOS DATOS CON LA INFORMACIÓN DEL PANEL DE INFINITYFREE
    define('DB_HOST', 'sql101.infinityfree.com'); // Corregido según imagen
    define('DB_NAME', 'if0_40796431_facturas');  // Verificado en imagen
    define('DB_USER', 'if0_40796431');           // Verificado en imagen
    define('DB_PASS', 'hhZAAlGxDuVMG');   // Tu contraseña del panel de hosting
    define('DB_CHARSET', 'utf8mb4');
    
    // Ruta base producción (Dinámica para evitar errores de 404 si está en raíz o subdirectorio)
    // En InfinityFree, si subiste a htdocs, esto debería ser '/'
    define('APP_URL', '/');
}

// Opciones de PDO
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // En producción no mostrar detalles del error por seguridad
    if ($host !== 'localhost') {
        die("Error de conexión a la base de datos. Verifica credenciales en config/database.php");
    } else {
        die("Error de conexión a la base de datos: " . $e->getMessage());
    }
}

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zona horaria
date_default_timezone_set('America/Caracas');
?>
