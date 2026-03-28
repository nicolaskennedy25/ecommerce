<?php
// =====================================================
// Patrón Strategy: Interfaz de Métodos de Pago
// Archivo: src/Payment/PaymentStrategy.php
//
// Define el contrato que todos los métodos de pago
// deben cumplir. Permite cambiar el algoritmo de pago
// en tiempo de ejecución sin modificar CheckoutService.
// =====================================================

interface PaymentStrategy {

    /**
     * Procesa el pago de la orden.
     *
     * @param float $total  Monto total a cobrar
     * @param array $datos  Datos específicos del método (número de tarjeta, CLABE, etc.)
     * @return array Resultado: ['ok' => bool, 'referencia' => string|null, 'mensaje' => string]
     */
    public function process(float $total, array $datos): array;

    /**
     * Retorna el nombre del método para guardar en BD.
     *
     * @return string 'tarjeta' | 'transferencia'
     */
    public function getMethodName(): string;
}
