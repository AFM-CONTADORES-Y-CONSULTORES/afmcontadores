
<?php
require dirname(__DIR__) . '/app/bootstrap.php';

cabecera('Inicio', 'Consultoría contable y fiscal');
?>

<section class="home" id="inicio">
  <div class="home-content">
    <h1>AFM Contadores y Consultores</h1>
    <p>Tu confianza, nuestro compromiso</p>

    <a href="/#servicios" class="btn btn-home">
      Conocer nuestros servicios
    </a>
  </div>
</section>

<section class="services" id="servicios">
  <div class="services-header">
    <h2 class="section-title">
      Nuestros servicios
    </h2>

    <p>
      Conozca todos los servicios especializados
      que ofrecemos para usted.
    </p>
  </div>

  <div class="services-grid">
    <article class="card">
      <h3 class="card-title">
        Contabilidad
      </h3>

      <p class="card-description">
        Soluciones contables para apoyar
        la gestión de su empresa.
      </p>
    </article>

    <article class="card">
      <h3 class="card-title">
        Asesoría fiscal
      </h3>

      <p class="card-description">
        Orientación profesional en materia
        tributaria y cumplimiento fiscal.
      </p>
    </article>

    <article class="card">
      <h3 class="card-title">
        Consultoría empresarial
      </h3>

      <p class="card-description">
        Acompañamiento para mejorar
        la organización y gestión del negocio.
      </p>
    </article>
  </div>
</section>

<?php pie(); ?>
