<?php
// =====================================================
// Estrategia de Pago: Transferencia Bancaria (SPEI)
// Archivo: src/Payment/BankTransferPayment.php
//
// Genera una referencia SPEI para que el cliente
// realice la transferencia desde su banco.
// =====================================================

require_once __DIR__ . '/PaymentStrategy.php';

class BankTransferPayment implements PaymentStrategy {

    public function getMethodName(): string {
        return 'transferencia';
    }

    /**
     * Genera referencia de transferencia SPEI.
     * El pago queda en estado 'pendiente' hasta
     * que se confirme la transferencia (webhook bancario).
     *
     * @param float $total  Monto total de la orden
     * @param array $datos  No requerido para transferencia
     * @return array
     */
    public function process(float $total, array $datos): array {

        // Generar referencia única para identificar la transferencia
        $referencia = 'SPEI-' . date('YmdHis') . '-' . rand(1000, 9999);

        $totalFmt = number_format($total, 2);

        return [
            'ok'         => true,
            'referencia' => $referencia,
            'mensaje'    => "Realiza una transferencia SPEI de \${$totalFmt} MXN con la referencia {$referencia}. "
                          . "Tu orden será procesada al confirmar el pago (1-2 horas hábiles).",
        ];
    }
}
