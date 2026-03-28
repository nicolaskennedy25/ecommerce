<?php
// =====================================================
// API Admin: Gestión de Productos
// Archivo: api/admin.php
//
// GET    → listar todos los productos
// POST   → crear nuevo producto (con imagen)
// PUT    → editar producto existente
// DELETE → eliminar producto
// =====================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Models/Producto.php';
require_once __DIR__ . '/../src/Repositories/ProductoRepository.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── Tipos de imagen permitidos (whitelist de seguridad) ──
define('IMG_DIR',       __DIR__ . '/../img/');
define('IMG_MAX_BYTES', 3 * 1024 * 1024);   // 3 MB máximo
define('IMG_TYPES',     ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('IMG_EXTS',      ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// ── Funciones de imagen ──────────────────────────────

/**
 * Sube la imagen recibida en $_FILES y retorna la ruta relativa.
 * Valida tipo MIME real (no solo extensión) para seguridad.
 *
 * @param array  $file     Entrada de $_FILES
 * @param string $nombreBase Nombre base para el archivo
 * @return string Ruta relativa: 'img/nombre.jpg'
 * @throws RuntimeException Si la imagen es inválida o el upload falla
 */
function subirImagen(array $file, string $nombreBase): string {

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new \RuntimeException('Error en la subida del archivo.');
    }

    if ($file['size'] > IMG_MAX_BYTES) {
        throw new \RuntimeException('La imagen supera el tamaño máximo de 3 MB.');
    }

    // Verificar tipo MIME real (no el que el cliente dice)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeReal, IMG_TYPES)) {
        throw new \RuntimeException('Tipo de imagen no permitido. Use JPG, PNG, WebP o GIF.');
    }

    // Obtener extensión real según MIME
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $ext    = $extMap[$mimeReal];

    // Nombre de archivo: slug del nombre del producto
    $slug     = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $nombreBase), '_'));
    $filename = $slug . '.' . $ext;
    $destino  = IMG_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destino)) {
        throw new \RuntimeException('No se pudo guardar la imagen en el servidor.');
    }

    return 'img/' . $filename;
}

/**
 * Elimina la imagen anterior si existe y no es el placeholder.
 *
 * @param string $imgUrl Ruta relativa 'img/nombre.jpg'
 */
function eliminarImagen(string $imgUrl): void {
    if (empty($imgUrl) || $imgUrl === 'img/placeholder.jpg') return;
    $path = __DIR__ . '/../' . $imgUrl;
    if (file_exists($path)) {
        @unlink($path);
    }
}

// ════════════════════════════════════════════════════
// RUTAS
// ════════════════════════════════════════════════════

try {
    $db   = getDB();
    $repo = new ProductoRepository();

    // ── GET: listar todos los productos (incluyendo inactivos) ──
    if ($method === 'GET') {
        $stmt = $db->query(
            'SELECT p.*, c.nombre AS categoria_nombre
             FROM productos p
             LEFT JOIN categorias c ON c.id = p.categoria_id
             ORDER BY p.id DESC'
        );
        echo json_encode($stmt->fetchAll());
        exit;
    }

    // ── POST: crear producto ─────────────────────────────
    if ($method === 'POST') {

        // Los datos vienen como multipart/form-data (para subir imagen)
        $nombre      = htmlspecialchars(trim($_POST['nombre']      ?? ''), ENT_QUOTES, 'UTF-8');
        $descripcion = htmlspecialchars(trim($_POST['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
        $precio      = filter_var($_POST['precio']      ?? 0, FILTER_VALIDATE_FLOAT);
        $stock       = filter_var($_POST['stock']       ?? 0, FILTER_VALIDATE_INT);
        $categoriaId = filter_var($_POST['categoria_id']?? 0, FILTER_VALIDATE_INT);

        if (!$nombre || $precio === false || $stock === false || !$categoriaId) {
            http_response_code(422);
            exit(json_encode(['error' => 'Campos requeridos: nombre, precio, stock, categoria_id']));
        }

        // Subir imagen si se adjuntó
        $imgUrl = 'img/placeholder.jpg';
        if (!empty($_FILES['imagen']['name'])) {
            $imgUrl = subirImagen($_FILES['imagen'], $nombre);
        }

        $stmt = $db->prepare(
            'INSERT INTO productos (categoria_id, nombre, descripcion, precio, stock, imagen_url, activo)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$categoriaId, $nombre, $descripcion, $precio, $stock, $imgUrl]);

        echo json_encode(['ok' => true, 'id' => (int)$db->lastInsertId(), 'imagen_url' => $imgUrl]);
        exit;
    }

    // ── PUT: editar producto ─────────────────────────────
    if ($method === 'PUT') {

        // PUT con imagen usa multipart → parsear manualmente o usar POST con _method
        // Para simplificar: recibir JSON sin imagen, o POST con campo _method=PUT
        parse_str(file_get_contents('php://input'), $put);
        $body = $put ?: [];

        // Si viene como JSON
        if (empty($body)) {
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
        }

        $id          = filter_var($body['id']          ?? 0, FILTER_VALIDATE_INT);
        $nombre      = htmlspecialchars(trim($body['nombre']      ?? ''), ENT_QUOTES, 'UTF-8');
        $descripcion = htmlspecialchars(trim($body['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8');
        $precio      = filter_var($body['precio']      ?? 0, FILTER_VALIDATE_FLOAT);
        $stock       = filter_var($body['stock']       ?? 0, FILTER_VALIDATE_INT);
        $categoriaId = filter_var($body['categoria_id']?? 0, FILTER_VALIDATE_INT);
        $activo      = isset($body['activo']) ? (int)(bool)$body['activo'] : 1;

        if (!$id || !$nombre || $precio === false || $stock === false) {
            http_response_code(422);
            exit(json_encode(['error' => 'Campos requeridos: id, nombre, precio, stock']));
        }

        $stmt = $db->prepare(
            'UPDATE productos
             SET categoria_id=?, nombre=?, descripcion=?, precio=?, stock=?, activo=?
             WHERE id=?'
        );
        $stmt->execute([$categoriaId, $nombre, $descripcion, $precio, $stock, $activo, $id]);

        echo json_encode(['ok' => true]);
        exit;
    }

    // ── DELETE: eliminar producto ────────────────────────
    if ($method === 'DELETE') {

        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $id   = filter_var($body['id'] ?? ($_GET['id'] ?? 0), FILTER_VALIDATE_INT);

        if (!$id) {
            http_response_code(422);
            exit(json_encode(['error' => 'Se requiere el id del producto.']));
        }

        // Obtener imagen antes de eliminar para borrarla del disco
        $stmt = $db->prepare('SELECT imagen_url FROM productos WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        // Eliminar (soft delete → inactivo, o hard delete)
        $stmt = $db->prepare('DELETE FROM productos WHERE id = ?');
        $stmt->execute([$id]);

        if ($row) eliminarImagen($row['imagen_url']);

        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido.']);

} catch (\Exception $e) {
    error_log('admin.php error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
