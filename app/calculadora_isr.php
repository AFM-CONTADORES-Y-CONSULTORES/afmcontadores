<?php
/**
 * ISR 2026 para sueldos
 * Anexo 8 RMF 2026, apartado B, tablas IV y V.
 */
function calcular_isr_2026(
    float $ingreso,
    string $periodicidad
): array {
    $tarifas = require __DIR__ . '/tarifas/isr_2026.php';

    if (
        !isset($tarifas[$periodicidad]) ||
        !is_finite($ingreso) ||
        $ingreso <= 0
    ) {
        throw new InvalidArgumentException(
            'Ingreso o periodicidad no válidos.'
        );
    }

    $ingreso = round($ingreso, 2);

    foreach ($tarifas[$periodicidad] as $fila) {
        [
            $limiteInferior,
            $limiteSuperior,
            $cuotaFija,
            $porcentaje
        ] = $fila;

        if (
            $ingreso >= $limiteInferior &&
            $ingreso <= $limiteSuperior
        ) {
            $excedente = round(
                $ingreso - $limiteInferior,
                2
            );

            $impuestoMarginal = round(
                $excedente * $porcentaje / 100,
                2
            );

            $isr = round(
                $cuotaFija + $impuestoMarginal,
                2
            );

            return [
                'ingreso' => $ingreso,
                'periodicidad' => $periodicidad,
                'limite_inferior' => $limiteInferior,
                'cuota_fija' => $cuotaFija,
                'porcentaje' => $porcentaje,
                'excedente' => $excedente,
                'impuesto_marginal' => $impuestoMarginal,
                'isr_antes_subsidio' => $isr,
            ];
        }
    }

    throw new RuntimeException(
        'No se encontró una tarifa para este ingreso.'
    );
}
