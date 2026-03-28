<?php
// =====================================================
// Configuración de Base de Datos con PDO
// Archivo: config/database.php
// SEGURIDAD: variables de entorno en producción
// =====================================================

define('DB_HOST',    'localhost');
define('DB_NAME',    'ecommerce_db');
define('DB_USER',    'root');
define('DB_PASS',    '');          // En producción: getenv('DB_PASSWORD')
define('DB_CHARSET', 'utf8mb4');

/**
 * Retorna una conexión PDO (Singleton).
 * EMULATE_PREPARES=false → prepared statements reales → previene SQL Injection.
 *
 * @return PDO
 * @throws RuntimeException si la conexión falla
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo !== null) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('DB Error: ' . $e->getMessage());
        throw new RuntimeException('Error de conexión a la base de datos.');
    }

    return $pdo;
}
