<?php
/**
 * ISR 2026 para sueldos, antes de subsidio y ajustes.
 * Anexo 8 RMF 2026, apartado B, tablas IV y V.
 */
function calcular_isr_2026(
    float $ingreso,
    string $periodicidad
): array {
    $tarifas = [
        'mensual' => [
            [0.01, 844.59, 0.00, 1.92],
            [844.60, 7168.51, 16.22, 6.40],
            [7168.52, 12598.02, 420.95, 10.88],
            [12598.03, 14644.64, 1011.68, 16.00],
            [14644.65, 17533.64, 1339.14, 17.92],
            [17533.65, 35362.83, 1856.84, 21.36],
            [35362.84, 55736.68, 5665.16, 23.52],
            [55736.69, 106410.50, 10457.09, 30.00],
            [106410.51, 141880.66, 25659.23, 32.00],
            [141880.67, 425641.99, 37009.69, 34.00],
            [425642.00, INF, 133488.54, 35.00],
        ],

        'quincenal' => [
            [0.01, 416.70, 0.00, 1.92],
            [416.71, 3537.15, 7.95, 6.40],
            [3537.16, 6216.15, 207.75, 10.88],
            [6216.16, 7225.95, 499.20, 16.00],
            [7225.96, 8651.40, 660.75, 17.92],
            [8651.41, 17448.75, 916.20, 21.36],
            [17448.76, 27501.60, 2795.25, 23.52],
            [27501.61, 52505.25, 5159.70, 30.00],
            [52505.26, 70006.95, 12660.75, 32.00],
            [70006.96, 210020.70, 18261.30, 34.00],
            [210020.71, INF, 65866.05, 35.00],
        ],
    ];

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
