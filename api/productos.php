<?php
// =====================================================
// API REST: Productos
// Archivo: api/productos.php
//
// GET /api/productos.php          → Lista todos
// GET /api/productos.php?id=1     → Detalle de uno
// GET /api/productos.php?q=texto  → Búsqueda
// GET /api/productos.php?cat=1    → Por categoría
// =====================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: public, max-age=60');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Models/Producto.php';
require_once __DIR__ . '/../src/Repositories/ProductoRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit(json_encode(['error' => 'Método no permitido. Use GET.']));
}

// Sanitizar parámetros GET
$id          = filter_input(INPUT_GET, 'id',  FILTER_VALIDATE_INT);
$busqueda    = filter_input(INPUT_GET, 'q',   FILTER_SANITIZE_SPECIAL_CHARS) ?: null;
$categoriaId = filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT) ?: null;

$repo = new ProductoRepository();

try {
    if ($id) {
        // Detalle de un producto específico
        $producto = $repo->findById($id);

        if (!$producto) {
            http_response_code(404);
            exit(json_encode(['error' => 'Producto no encontrado.']));
        }

        echo json_encode($producto->toArray());

    } else {
        // Listado con filtros opcionales
        $productos = $repo->findAll($busqueda, $categoriaId);

        echo json_encode([
            'total'     => count($productos),
            'productos' => array_map(fn($p) => $p->toArray(), $productos),
        ]);
    }

} catch (\Exception $e) {
    error_log('productos.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor.']);
}
