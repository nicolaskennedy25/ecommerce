<?php
// =====================================================
// CheckoutService - Lógica de negocio del checkout
// Archivo: src/Services/CheckoutService.php
//
// Principio SRP: una sola responsabilidad.
// Coordina: Validación + Stock + Strategy de Pago + BD.
// Usa transacciones MySQL para garantizar atomicidad.
// =====================================================

require_once __DIR__ . '/../Repositories/ProductoRepository.php';
require_once __DIR__ . '/../Payment/PaymentStrategy.php';
require_once __DIR__ . '/../../config/database.php';

class CheckoutService {

    private ProductoRepository $productos;
    private PaymentStrategy    $paymentStrategy;

    /**
     * Inyección de dependencia de la estrategia de pago (Patrón Strategy).
     * El servicio no sabe qué método de pago se usará hasta runtime.
     *
     * @param PaymentStrategy $strategy Estrategia de pago seleccionada
     */
    public function __construct(PaymentStrategy $strategy) {
        $this->productos       = new ProductoRepository();
        $this->paymentStrategy = $strategy;
    }

    /**
     * Procesa una orden completa de forma atómica.
     *
     * Flujo:
     * 1. Validar que todos los productos existen y tienen stock
     * 2. Calcular el total real desde BD (no confiar en el cliente)
     * 3. Procesar el pago con la estrategia seleccionada
     * 4. Guardar orden e items en BD dentro de una transacción
     * 5. Descontar stock de cada producto
     *
     * @param array $cliente    ['nombre', 'email']
     * @param array $items      [['producto_id', 'cantidad'], ...]
     * @param array $datosPago  Datos específicos del método de pago
     * @return array Resultado del checkout
     */
    public function procesarOrden(array $cliente, array $items, array $datosPago): array {

        // ── 1. Validar items y calcular total real desde BD ──
        $itemsValidos = [];
        $total        = 0.0;

        foreach ($items as $item) {
            $productoId = (int)($item['producto_id'] ?? 0);
            $cantidad   = (int)($item['cantidad']    ?? 0);

            if ($productoId <= 0 || $cantidad <= 0) {
                return ['ok' => false, 'error' => 'Item inválido en el carrito.'];
            }

            $producto = $this->productos->findById($productoId);

            if (!$producto) {
                return ['ok' => false, 'error' => "Producto #{$productoId} no existe o está inactivo."];
            }

            if (!$producto->tieneStock($cantidad)) {
                return ['ok' => false, 'error' => "Stock insuficiente para: {$producto->nombre} (disponible: {$producto->stock})."];
            }

            $total          += $producto->precio * $cantidad;
            $itemsValidos[]  = ['producto' => $producto, 'cantidad' => $cantidad];
        }

        if (empty($itemsValidos)) {
            return ['ok' => false, 'error' => 'El carrito está vacío.'];
        }

        // ── 2. Procesar pago (Patrón Strategy) ──────────────
        $pagResult = $this->paymentStrategy->process($total, $datosPago);

        if (!$pagResult['ok']) {
            return ['ok' => false, 'error' => $pagResult['mensaje']];
        }

        // ── 3. Guardar en BD con transacción (atomicidad) ───
        try {
            getDB()->beginTransaction();

            // Crear la orden
            $ordenId = $this->crearOrden([
                'cliente_nombre'  => $cliente['nombre'],
                'cliente_email'   => $cliente['email'],
                'total'           => $total,
                'metodo_pago'     => $this->paymentStrategy->getMethodName(),
                'estado'          => $pagResult['ok'] ? 'pagado' : 'pendiente',
                'referencia_pago' => $pagResult['referencia'],
            ]);

            // Guardar items y descontar stock
            foreach ($itemsValidos as $item) {
                $this->agregarItem($ordenId, $item['producto']->id, $item['cantidad'], $item['producto']->precio);
                $this->productos->decrementStock($item['producto']->id, $item['cantidad']);
            }

            getDB()->commit();

            return [
                'ok'         => true,
                'orden_id'   => $ordenId,
                'total'      => $total,
                'total_fmt'  => '$' . number_format($total, 2) . ' MXN',
                'referencia' => $pagResult['referencia'],
                'mensaje'    => $pagResult['mensaje'],
                'metodo'     => $this->paymentStrategy->getMethodName(),
            ];

        } catch (\Exception $e) {
            getDB()->rollBack();   // Revertir todo si algo falla
            error_log('CheckoutService error: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Error procesando la orden. Por favor intente nuevamente.'];
        }
    }

    /**
     * Inserta la orden en BD y retorna su ID.
     *
     * @param array $datos Datos de la orden
     * @return int ID de la orden creada
     */
    private function crearOrden(array $datos): int {
        $stmt = getDB()->prepare(
            'INSERT INTO ordenes (cliente_nombre, cliente_email, total, metodo_pago, estado, referencia_pago)
             VALUES (:nombre, :email, :total, :metodo, :estado, :ref)'
        );
        $stmt->execute([
            ':nombre' => $datos['cliente_nombre'],
            ':email'  => $datos['cliente_email'],
            ':total'  => $datos['total'],
            ':metodo' => $datos['metodo_pago'],
            ':estado' => $datos['estado'],
            ':ref'    => $datos['referencia_pago'],
        ]);
        return (int) getDB()->lastInsertId();
    }

    /**
     * Inserta un item en la tabla orden_items.
     *
     * @param int   $ordenId    ID de la orden
     * @param int   $productoId ID del producto
     * @param int   $cantidad   Unidades compradas
     * @param float $precio     Precio unitario al momento de la compra
     */
    private function agregarItem(int $ordenId, int $productoId, int $cantidad, float $precio): void {
        $stmt = getDB()->prepare(
            'INSERT INTO orden_items (orden_id, producto_id, cantidad, precio_unit)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$ordenId, $productoId, $cantidad, $precio]);
    }
}
