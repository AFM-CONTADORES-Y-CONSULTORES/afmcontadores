<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_PATH . '/articulos/web.php';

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


iniciar_sesion();

$serviciosOpciones = [
    'auditoria' => 'Auditoría & Compliance',
    'fiscal'    => 'Fiscal',
    'legal'     => 'Legal',
    'bps'       => 'Business Process Solutions',
    'servico'   => 'Servicio / prácticas profesionales',
];

$contactoExito = '';
if (!empty($_SESSION['contacto_exito'])) {
    $contactoExito = (string)$_SESSION['contacto_exito'];
    unset($_SESSION['contacto_exito']);
}

$contactoErrores = [];
$form = [
    'nombre'   => '',
    'correo'   => '',
    'telefono' => '',
    'servicio' => '',
    'mensaje'  => '',
];

$metodo = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

$periodosIsr = [
    'mensual' => 'Mensual',
    'quincenal' => 'Quincenal (15 días)',
];
$ingresoIsr = '';
$periodicidadIsr = 'mensual';
$errorIsr = '';
$resultadoIsr = null;
$esFormularioIsr = $metodo === 'POST' && ($_POST['formulario'] ?? '') === 'isr';

if ($esFormularioIsr) {
    $ingresoIsr = trim((string) ($_POST['ingreso'] ?? ''));
    $periodicidadIsr = (string) ($_POST['periodicidad'] ?? '');

    if (!csrf_valido()) {
        $errorIsr = 'La sesión expiró. Intenta nuevamente.';
    } elseif (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D', $ingresoIsr) || (float) $ingresoIsr <= 0) {
        $errorIsr = 'Ingresa un monto válido mayor que cero, con hasta dos decimales.';
    } elseif (!array_key_exists($periodicidadIsr, $periodosIsr)) {
        $errorIsr = 'Selecciona una periodicidad válida.';
    } else {
        $resultadoIsr = calcular_isr_2026((float) $ingresoIsr, $periodicidadIsr);
    }
}

if ($metodo === 'POST' && !$esFormularioIsr) {
    $form['nombre']   = trim((string)(isset($_POST['nombre']) ? $_POST['nombre'] : ''));
    $form['correo']   = trim((string)(isset($_POST['correo']) ? $_POST['correo'] : ''));
    $form['telefono'] = trim((string)(isset($_POST['telefono']) ? $_POST['telefono'] : ''));
    $form['servicio'] = trim((string)(isset($_POST['servicio']) ? $_POST['servicio'] : ''));
    $form['mensaje']  = trim((string)(isset($_POST['mensaje']) ? $_POST['mensaje'] : ''));
    $privacidad       = !empty($_POST['privacidad']);

    if (!csrf_valido()) {
        $contactoErrores[] = 'La sesión caducó. Por favor intenta enviar el formulario nuevamente.';
    }
    if ($form['nombre'] === '' || mb_strlen($form['nombre']) > 120) {
        $contactoErrores[] = 'Ingresa tu nombre completo.';
    }
    if (!filter_var($form['correo'], FILTER_VALIDATE_EMAIL)) {
        $contactoErrores[] = 'Ingresa un correo electrónico válido.';
    }
    if ($form['telefono'] !== '' && mb_strlen($form['telefono']) > 15) {
        $contactoErrores[] = 'El número de teléfono es demasiado largo.';
    }
    if (!array_key_exists($form['servicio'], $serviciosOpciones)) {
        $contactoErrores[] = 'Selecciona un servicio de interés válido.';
    }
    if ($form['mensaje'] === '' || mb_strlen($form['mensaje']) > 3000) {
        $contactoErrores[] = 'Escribe el mensaje o resumen de tu consulta.';
    }
    if (!$privacidad) {
        $contactoErrores[] = 'Debes aceptar la política de tratamiento de datos personales.';
    }

    if (!$contactoErrores) {
        try {
            enviar_correo_contacto([
                'nombre'          => $form['nombre'],
                'correo'          => $form['correo'],
                'telefono'        => $form['telefono'],
                'servicio'        => $form['servicio'],
                'servicio_nombre' => $serviciosOpciones[$form['servicio']],
                'mensaje'         => $form['mensaje'],
            ]);
            $_SESSION['contacto_exito'] = 'Tu consulta ha sido enviada con éxito. Nos pondremos en contacto contigo a la brevedad.';
            redirigir('/#contacto');
        } catch (Throwable $e) {
            $contactoErrores[] = 'No se pudo enviar el mensaje en este momento. Por favor inténtalo más tarde o contáctanos por WhatsApp.';
        }
    }
}

cabecera('Inicio', 'Consultoría contable y fiscal', false, articulos_recursos());
?>
<section id="inicio">
    <img src="/assets/img/hero-image.png" alt="Oficinas de AFM Contadores y Consultores" class="hero-img">
    <div class="contenedor hero-contenido">
        <h1>AFM Contadores y Consultores</h1>
        <p>Tu confianza, nuestro compromiso</p>
    </div>
</section>


<section id="servicios">
    <div class="servicios-encabezado">
        <h2>Servicios especializados</h2>
        <p>Conoce todos los servicios especializados que ofrecemos para ti</p>
    </div>

    <div class="servicios-grid">
        <article class="servicio-card">
            <h3>Auditoría &amp; Compliance</h3>
            <p class="servicio-descripcion">Exámenes independientes con estándares fiscalizadores y normas
                internacionales para la alta dirección.</p>
            <input type="checkbox" id="mas-auditoria" class="servicio-toggle">
            <ul class="servicio-lista">
                <li>Auditoría para efectos financieros</li>
                <li>Auditoría para efectos fiscales y de IMSS</li>
                <li>Auditoría para impuestos estatales</li>
                <li>Auditoría financiera y presupuestal para entidades gubernamentales</li>
                <li>Auditoría de costos y presupuestos</li>
                <li class="servicio-extra">Dictamen por enajenación de acciones</li>
                <li class="servicio-extra">Dictamen por capitalización de pasivos</li>
                <li class="servicio-extra">Análisis de riesgos de control interno</li>
                <li class="servicio-extra">Apertura y cierre de sociedades</li>
                <li class="servicio-extra">Consultoría en temas fiscales, laborales y legales</li>
                <li class="servicio-extra">Estudios de factibilidad de negocios</li>
                <li class="servicio-extra">Trabajos de aseguramiento para procesos corporativos</li>
            </ul>
            <label for="mas-auditoria" class="servicio-ver-mas">
                <img src="/assets/img/icon-arrow-down.svg" alt="" width="16" height="16">
                <span class="texto-mas">Ver más...</span>
                <span class="texto-menos">Ver menos</span>
            </label>
        </article>

        <article class="servicio-card">
            <h3>Fiscal</h3>
            <p class="servicio-descripcion">Estrategias de planeación fiscal, precios de transferencia y herramientas
                analíticas ante inconsistencias con el SAT.</p>
            <ul class="servicio-lista">
                <li>Fiscalidad de empresas</li>
                <li>Auditoría forense</li>
                <li>Análisis de riesgo empresarial</li>
                <li>Impuestos indirectos y estatales</li>
                <li>Seguridad social</li>
                <li>Fiscalidad internacional</li>
                <li>Tax technology</li>
            </ul>
        </article>

        <article class="servicio-card">
            <h3>Legal</h3>
            <p class="servicio-descripcion">Asesoría jurídica integral, defensa fiscal y acompañamiento corporativo para
                proteger el patrimonio de tu empresa.</p>
            <ul class="servicio-lista">
                <li>Litigio fiscal</li>
                <li>Servicios fiscales laborales</li>
                <li>Derecho público y administrativo</li>
                <li>Servicios legales tributarios</li>
                <li>Fusiones y adquisiciones (M&amp;A)</li>
            </ul>
        </article>

        <article class="servicio-card">
            <h3>Business Process Solutions</h3>
            <p class="servicio-descripcion">Gestión y tercerización eficiente de procesos contables, financieros y de
                nómina para optimizar tu operación diaria.</p>
            <ul class="servicio-lista">
                <li>Operación de finanzas</li>
                <li>Operación de nóminas</li>
                <li>Cumplimiento fiscal y tributario</li>
                <li>Contabilidad y bookkeeping</li>
            </ul>
        </article>
    </div>
</section>

<section class="isr" id="calculadora-isr" aria-labelledby="isr-titulo">

    <!-- Encabezado -->
    <div class="isr-encabezado">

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

            <?php if ($errorIsr !== ''): ?>
                <p class="isr-alerta" role="alert">
                    <?= h($errorIsr) ?>
                </p>
            <?php endif; ?>

            <form
                method="post"
                action="/#calculadora-isr"
            >

                <?= csrf_campo() ?>
                <input type="hidden" name="formulario" value="isr">

                <div class="isr-campo">

                    <label for="ingreso">
                        Ingreso gravable (MXN)
                        <span class="isr-requerido">*</span>
                    </label>

                    <div class="isr-monto">
                        <span class="isr-simbolo" aria-hidden="true">$</span>
                        <input
                            type="number"
                            id="ingreso"
                            name="ingreso"
                            min="0.01"
                            max="999999999.99"
                            step="0.01"
                            placeholder="0.00"
                            value="<?= h($ingresoIsr) ?>"
                            required
                        >
                    </div>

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

                        <?php foreach ($periodosIsr as $clave => $nombre): ?>

                            <option
                                value="<?= h($clave) ?>"
                                <?= $periodicidadIsr === $clave ? 'selected' : '' ?>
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
                    <?= $resultadoIsr !== null
                        ? '$' . number_format(
                            $resultadoIsr['isr_antes_subsidio'],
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
                        <?= $resultadoIsr !== null
                            ? '$' . number_format($resultadoIsr['ingreso'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Periodicidad</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? h($periodosIsr[$resultadoIsr['periodicidad']])
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Límite inferior</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? '$' . number_format($resultadoIsr['limite_inferior'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Excedente</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? '$' . number_format($resultadoIsr['excedente'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Tasa marginal</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? number_format($resultadoIsr['porcentaje'], 2) . '%'
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Impuesto marginal</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? '$' . number_format($resultadoIsr['impuesto_marginal'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

                <div class="isr-resumen-fila">
                    <dt>Cuota fija</dt>
                    <dd>
                        <?= $resultadoIsr !== null
                            ? '$' . number_format($resultadoIsr['cuota_fija'], 2)
                            : '—'
                        ?>
                    </dd>
                </div>

            </dl>

        </section>

    </div>

</section>

<?php require APP_PATH . '/vistas/articulos/novedades.php'; ?>

<section id="nosotros">
    <div class="nosotros-contenido">
        <div class="nosotros-encabezado">
            <h2>Acerca de nosotros</h2>
            <p>Descubre por qué somos el aliado contable, fiscal y legal en quien confían las empresas para proteger su
                patrimonio.</p>
        </div>

        <div class="nosotros-tabs">
            <input type="radio" name="nosotros-tab" id="tab-acerca" class="nosotros-radio" checked>
            <input type="radio" name="nosotros-tab" id="tab-mision" class="nosotros-radio">
            <input type="radio" name="nosotros-tab" id="tab-vision" class="nosotros-radio">
            <input type="radio" name="nosotros-tab" id="tab-valores" class="nosotros-radio">

            <div class="nosotros-titulos">
                <label for="tab-acerca" class="nosotros-titulo">Acerca de AFM</label>
                <label for="tab-mision" class="nosotros-titulo">Misión</label>
                <label for="tab-vision" class="nosotros-titulo">Visión</label>
                <label for="tab-valores" class="nosotros-titulo">Valores</label>
            </div>

            <div class="nosotros-paneles">
                <article class="nosotros-panel panel-acerca">
                    <h3>Quiénes somos y qué nos mueve</h3>
                    <p>En AFM Consultoría, nuestro propósito es generar un impacto a través de nuestros servicios. Nos
                        lleva a centrarnos en promover la sostenibilidad, integridad y comunicación abierta y honesta
                        compartida a través de todo lo que hacemos: porque ese es el tipo de efecto que importa para
                        nosotros y para nuestros clientes, nuestros profesionales y nuestras comunidades.</p>
                </article>

                <article class="nosotros-panel panel-mision">
                    <h3>Nuestro propósito con cada cliente</h3>
                    <p>Ser pilar corporativo de nuestros clientes ofreciendo soluciones al alcance de sus necesidades
                    </p>
                </article>

                <article class="nosotros-panel panel-vision">
                    <h3>Hacia dónde proyectamos nuestra firma</h3>
                    <p>Ser la empresa número uno del sureste del país en ofrecer soluciones contables, fiscales y
                        financieras hacía nuestros clientes y convertirnos en una de las principales opciones de futuros
                        prospectos.</p>
                </article>

                <article class="nosotros-panel panel-valores">
                    <h3>Los pilares de nuestra práctica profesional</h3>
                    <p>Actuamos bajo estrictos estándares de integridad, cuidado, liderazgo y colaboración, construyendo
                        relaciones de confianza a largo plazo con cada organización que deposita su patrimonio en
                        nuestras manos.</p>
                </article>
            </div>
        </div>
    </div>

    <div class="nosotros-media">
        <img src="/assets/img/nosotros-imagen.png" alt="Equipo de AFM Contadores y Consultores en sesión de trabajo"
            class="nosotros-imagen">
    </div>
</section>

<section id="contacto">
    <article class="contacto-informacion">
        <h2>Información de contacto</h2>
        <p class="contacto-intro">Estamos listos para escucharte. Ponte en contacto con nosotros y recibe atención
            directa de nuestros especialistas.</p>

        <div class="contacto-canales">
            <div class="contacto-card">
                <span class="contacto-icono">
                    <img src="/assets/img/icon-location.svg" alt="" width="16" height="20">
                </span>
                <div class="contacto-datos">
                    <h4>Oficina Principal</h4>
                    <p>División del Norte #505, Col. Emiliano Zapata, Coatzacoalcos, México</p>
                </div>
            </div>

            <div class="contacto-card">
                <span class="contacto-icono">
                    <img src="/assets/img/icon-phone.svg" alt="" width="18" height="18">
                </span>
                <div class="contacto-datos">
                    <h4>Teléfono &amp; WhatsApp</h4>
                    <p><a href="tel:+529212552550">Teléfono: 921 255 2550</a></p>
                    <p><a href="https://wa.me/529212552550" target="_blank" rel="noopener"
                            class="contacto-destacado">WhatsApp Oficial: +52 921 255 2550</a></p>
                </div>
            </div>

            <div class="contacto-card">
                <span class="contacto-icono">
                    <img src="/assets/img/icon-mail.svg" alt="" width="20" height="16">
                </span>
                <div class="contacto-datos">
                    <h4>Correo Electrónico</h4>
                    <p><a href="mailto:contacto@afmcontadores.com"
                            class="contacto-destacado">contacto@afmcontadores.com</a></p>
                </div>
            </div>
        </div>

        <div class="contacto-redes">
            <span>Redes Oficiales:</span>
            <a href="https://www.facebook.com/AFMAccounting" class="red-btn">
                <img src="/assets/img/icon-facebook.svg" alt="" width="14" height="14">
                <span>Facebook</span>
            </a>
            <a href="https://www.instagram.com/afmaccouting" class="red-btn">
                <img src="/assets/img/icon-instagram.svg" alt="" width="14" height="12">
                <span>Instagram</span>
            </a>
        </div>

        <div class="contacto-mapa">
            <iframe title="Ubicación de AFM Contadores en Coatzacoalcos"
                src="https://www.google.com/maps?q=Divisi%C3%B3n+del+Norte+505,+Emiliano+Zapata,+Coatzacoalcos,+Veracruz,+M%C3%A9xico&amp;output=embed"
                loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </article>

    <article class="contacto-formulario">
        <h3>Solicite su Asesoría Personalizada</h3>

        <?php if ($contactoExito !== ''): ?>
        <div class="alerta-exito" role="status">
            <p><?= h($contactoExito) ?></p>
        </div>
        <?php endif; ?>

        <?php if ($contactoErrores): ?>
        <div class="alerta-error" role="alert">
            <?php foreach ($contactoErrores as $err): ?>
            <p><?= h($err) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form action="/#contacto" method="post" class="form-contacto">
            <?= csrf_campo() ?>
            <div class="form-fila">
                <div class="form-campo">
                    <label for="nombre">Nombre Completo <span class="requerido">*</span></label>
                    <input type="text" id="nombre" name="nombre" placeholder="Nombre completo"
                        value="<?= h($form['nombre']) ?>" required>
                </div>
                <div class="form-campo">
                    <label for="correo">Correo Electrónico <span class="requerido">*</span></label>
                    <input type="email" id="correo" name="correo" placeholder="ejemplo@empresa.com"
                        value="<?= h($form['correo']) ?>" required>
                </div>
            </div>

            <div class="form-fila">
                <div class="form-campo">
                    <label for="telefono">Número de teléfono <span class="opcional">(Opcional)</span></label>
                    <input type="tel" id="telefono" name="telefono" placeholder="+52 921 255 2550"
                        value="<?= h($form['telefono']) ?>">
                </div>
                <div class="form-campo">
                    <label for="servicio">Servicio de Interés <span class="requerido">*</span></label>
                    <select id="servicio" name="servicio" required>
                        <option value="" disabled <?= $form['servicio'] === '' ? 'selected' : '' ?>>Seleccione un
                            servicio...</option>
                        <?php foreach ($serviciosOpciones as $clave => $etiqueta): ?>
                        <option value="<?= h($clave) ?>" <?= $form['servicio'] === $clave ? 'selected' : '' ?>>
                            <?= h($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-campo">
                <label for="mensaje">Mensaje de su consulta <span class="requerido">*</span></label>
                <textarea id="mensaje" name="mensaje" rows="4"
                    placeholder="Describa brevemente su situación, dudas tributarias o requerimiento contable..."
                    required><?= h($form['mensaje']) ?></textarea>
            </div>

            <label class="form-check">
                <input type="checkbox" name="privacidad" value="1" required>
                <span>Acepto la política de tratamiento de datos personales</span>
            </label>

            <button type="submit" class="btn-enviar">
                <img src="/assets/img/icon-send.svg" alt="" width="16" height="14">
                <span>Enviar Consulta</span>
            </button>
        </form>
    </article>
</section>

<script>
(function () {
    const ingreso = document.getElementById('ingreso');
    if (!ingreso) return;
    ingreso.addEventListener('blur', function () {
        if (this.value.trim() === '') return;
        const numero = Number(this.value);
        if (Number.isFinite(numero) && numero >= 0 && numero <= 999999999.99) {
            this.value = numero.toFixed(2);
        }
    });
})();
</script>

<?php pie();