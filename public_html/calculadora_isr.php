<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/calculadora_isr.php';

// Start session before rendering HTML (csrf_campo uses the session).
iniciar_sesion();

$periodos = [
    'mensual' => 'Mensual',
    'quincenal' => 'Quincenal (15 días)',
];

$ingreso = '';
$periodicidad = 'mensual';
$error = '';
$resultado = null;

// Procesar el formulario.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $ingreso = trim(
        (string) ($_POST['ingreso'] ?? '')
    );

    $periodicidad = (string) (
        $_POST['periodicidad'] ?? ''
    );

    // Validación de seguridad.
    if (!csrf_valido()) {
        $error = 'La sesión expiró. Intenta nuevamente.';

    } elseif (
        !preg_match(
            '/^\d{1,9}(?:\.\d{1,2})?$/D',
            $ingreso
        ) ||
        (float) $ingreso <= 0
    ) {
        $error = 'Ingresa un monto válido mayor que cero, con hasta dos decimales.';

    } elseif (
        !array_key_exists($periodicidad, $periodos)
    ) {
        $error = 'Selecciona una periodicidad válida.';

    } else {
        // Llamada a la lógica fiscal.
        $resultado = calcular_isr_2026(
            (float) $ingreso,
            $periodicidad
        );
    }
}

cabecera(
    'Calculadora de ISR 2026',
    'Estimación de ISR sobre sueldos por periodo, antes de subsidio.'
);
?>

<link
    rel="stylesheet"
    href="/assets/css/calculadora_isr.css"
>

<section class="isr" aria-labelledby="isr-titulo">

    <!-- Encabezado -->
    <div class="isr-encabezado">

        <span class="isr-etiqueta">
            HERRAMIENTAS FISCALES
        </span>

        <h1 id="isr-titulo">
            Calculadora de ISR 2026
        </h1>

        <p>
            Obtén una estimación del ISR sobre tu
            sueldo según la tarifa mensual o de 15 días.
        </p>

    </div>

    <div class="isr-contenido">

        <!-- Formulario -->
        <section
            class="isr-formulario"
            aria-labelledby="isr-datos"
        >

            <h2 id="isr-datos">
                Datos de tu ingreso
            </h2>

            <p class="isr-descripcion">
                Introduce el ingreso gravable del
                periodo antes de retenciones.
            </p>

            <?php if ($error !== ''): ?>
                <p class="isr-alerta" role="alert">
                    <?= h($error) ?>
                </p>
            <?php endif; ?>

            <form
                method="post"
                action="/calculadora_isr.php"
            >

                <?= csrf_campo() ?>

                <div class="isr-campo">

                    <label for="ingreso">
                        Ingreso gravable (MXN)
                        <span class="isr-requerido">*</span>
                    </label>

                    <input
                        type="number"
                        id="ingreso"
                        name="ingreso"
                        min="0.01"
                        max="999999999.99"
                        step="0.01"
                        placeholder="Ej. 15000.00"
                        value="<?= h($ingreso) ?>"
                        required
                    >

                    <small>
                        Ingresa el monto gravable
                        correspondiente al periodo.
                    </small>

                </div>

                <div class="isr-campo">

                    <label for="periodicidad">
                        Periodicidad
                        <span class="isr-requerido">*</span>
                    </label>

                    <select
                        id="periodicidad"
                        name="periodicidad"
                        required
                    >

                        <?php foreach ($periodos as $clave => $nombre): ?>

                            <option
                                value="<?= h($clave) ?>"
                                <?= $periodicidad === $clave ? 'selected' : '' ?>
                            >
                                <?= h($nombre) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Botón original de AFM -->
                <button
                    type="submit"
                    class="btn-enviar"
                >
                    Calcular ISR
                </button>

            </form>
        </section>

        <!-- Resultados -->
        <section
            class="isr-resultados"
            aria-labelledby="isr-resultado-titulo"
        >

            <h2 id="isr-resultado-titulo">
                Resultado de la estimación
            </h2>

            <div
                class="isr-resultado-principal"
                aria-live="polite"
            >

                <span>
                    ISR según tarifa, antes de subsidio
                </span>

                <p class="isr-cantidad">
                    <?= $resultado !== null
                        ? '$' . number_format(
                            $resultado['isr_antes_subsidio'],
                            2
                        )
                        : '—'
                    ?>
                </p>

                <span class="isr-estado">
                    Tarifas de ISR 2026
                </span>

            </div>

            <!-- Desglose -->
            <dl class="isr-resumen">

                <div class="isr-resumen-fila">
                    <dt>Ingreso gravable</dt>
                    <dd>
                        <?= $resultado !== null
                            ? '$' . number_format($resultado['ingreso'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Periodicidad</dt>
                    <dd>
                        <?= $resultado !== null
                            ? h($periodos[$resultado['periodicidad']])
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Límite inferior</dt>
                    <dd>
                        <?= $resultado !== null
                            ? '$' . number_format($resultado['limite_inferior'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Excedente</dt>
                    <dd>
                        <?= $resultado !== null
                            ? '$' . number_format($resultado['excedente'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Tasa marginal</dt>
                    <dd>
                        <?= $resultado !== null
                            ? number_format($resultado['porcentaje'], 2) . '%'
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Impuesto marginal</dt>
                    <dd>
                        <?= $resultado !== null
                            ? '$' . number_format($resultado['impuesto_marginal'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Cuota fija</dt>
                    <dd>
                        <?= $resultado !== null
                            ? '$' . number_format($resultado['cuota_fija'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

            </dl>

        </section>

    </div>

    <p class="isr-nota-final">
        Esta estimación corresponde únicamente a la
        tarifa del ISR 2026 antes de subsidio para el
        empleo, exenciones, ajustes de nómina y cuotas
        de seguridad social. No representa necesariamente
        el ISR retenido por tu empleador ni tu sueldo neto.
    </p>

</section>

<?php pie(); ?>
