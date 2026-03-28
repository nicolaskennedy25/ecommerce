<?php
// =====================================================
// Estrategia de Pago: Tarjeta de Crédito/Débito
// Archivo: src/Payment/CreditCardPayment.php
//
// En producción integrar: Stripe, Conekta, OpenPay.
// Incluye validación Luhn para número de tarjeta.
// =====================================================

require_once __DIR__ . '/PaymentStrategy.php';

class CreditCardPayment implements PaymentStrategy {

    public function getMethodName(): string {
        return 'tarjeta';
    }

    /**
     * Procesa el pago con tarjeta.
     * Valida el número con el algoritmo Luhn antes de intentar cobro.
     *
     * @param float $total  Monto a cobrar
     * @param array $datos  ['numero', 'nombre', 'expiry', 'cvv']
     * @return array
     */
    public function process(float $total, array $datos): array {

        // Limpiar número de tarjeta (solo dígitos)
        $numero = preg_replace('/\D/', '', $datos['numero'] ?? '');

        // Validar longitud mínima
        if (strlen($numero) < 13 || strlen($numero) > 19) {
            return [
                'ok'         => false,
                'referencia' => null,
                'mensaje'    => 'Número de tarjeta inválido (longitud incorrecta).',
            ];
        }

        // Validar con algoritmo Luhn
        if (!$this->luhnCheck($numero)) {
            return [
                'ok'         => false,
                'referencia' => null,
                'mensaje'    => 'Número de tarjeta inválido (dígito verificador incorrecto).',
            ];
        }

        // Validar nombre del titular
        if (empty(trim($datos['nombre'] ?? ''))) {
            return [
                'ok'         => false,
                'referencia' => null,
                'mensaje'    => 'Nombre del titular es requerido.',
            ];
        }

        // En producción: llamar a Stripe/Conekta API aquí
        // DEMO: Simular aprobación con referencia única
        $referencia = 'TXN-' . strtoupper(bin2hex(random_bytes(4)));

        return [
            'ok'         => true,
            'referencia' => $referencia,
            'mensaje'    => "Pago aprobado con tarjeta terminada en " . substr($numero, -4),
        ];
    }

    /**
     * Algoritmo Luhn: validación estándar de números de tarjeta.
     * Detecta errores tipográficos en el número de tarjeta.
     *
     * @param string $num Número de tarjeta (solo dígitos)
     * @return bool
     */
    private function luhnCheck(string $num): bool {
        $sum = 0;
        $len = strlen($num);
        $alt = false;

        for ($i = $len - 1; $i >= 0; $i--) {
            $d = (int) $num[$i];
            if ($alt) {
                $d *= 2;
                if ($d > 9) $d -= 9;
            }
            $sum += $d;
            $alt  = !$alt;
        }

        return $sum % 10 === 0;
    }
}
