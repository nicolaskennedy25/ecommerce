<?php
// =====================================================
// API: POST /api/checkout.php
// Archivo: api/checkout.php
//
// Body JSON: {
//   cliente:    { nombre, email },
//   items:      [{ producto_id, cantidad }, ...],
//   metodo_pago: 'tarjeta' | 'transferencia',
//   datos_pago: { numero, nombre, expiry, cvv }
// }
// =====================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'Método no permitido. Use POST.']));
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Models/Producto.php';
require_once __DIR__ . '/../src/Repositories/ProductoRepository.php';
require_once __DIR__ . '/../src/Payment/PaymentStrategy.php';
require_once __DIR__ . '/../src/Payment/CreditCardPayment.php';
require_once __DIR__ . '/../src/Payment/BankTransferPayment.php';
require_once __DIR__ . '/../src/Services/CheckoutService.php';

// ── Leer y parsear body JSON ─────────────────────────
$body = json_decode(file_get_contents('php://input'), true);

if (!$body) {
    http_response_code(400);
    exit(json_encode(['error' => 'JSON inválido o body vacío.']));
}

// ── Validar y sanitizar datos del cliente ────────────
$clienteNombre = htmlspecialchars(trim($body['cliente']['nombre'] ?? ''), ENT_QUOTES, 'UTF-8');
$clienteEmail  = filter_var($body['cliente']['email'] ?? '', FILTER_VALIDATE_EMAIL);

if (!$clienteNombre || !$clienteEmail) {
    http_response_code(422);
    exit(json_encode(['error' => 'Nombre y email válidos son requeridos.']));
}

// ── Seleccionar estrategia de pago (Patrón Factory + Strategy) ──
$estrategias = [
    'tarjeta'       => CreditCardPayment::class,
    'transferencia' => BankTransferPayment::class,
];

$metodo = $body['metodo_pago'] ?? 'tarjeta';

if (!array_key_exists($metodo, $estrategias)) {
    http_response_code(422);
    exit(json_encode(['error' => "Método de pago '{$metodo}' no soportado. Use: tarjeta o transferencia."]));
}

// Instanciar la estrategia seleccionada (Patrón Strategy)
$strategy = new $estrategias[$metodo]();

// ── Ejecutar checkout ────────────────────────────────
$service = new CheckoutService($strategy);

$resultado = $service->procesarOrden(
    cliente:    ['nombre' => $clienteNombre, 'email' => $clienteEmail],
    items:      $body['items']      ?? [],
    datosPago:  $body['datos_pago'] ?? []
);

http_response_code($resultado['ok'] ? 200 : 422);
echo json_encode($resultado);
