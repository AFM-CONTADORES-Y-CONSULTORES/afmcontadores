</main>
<footer class="site-footer">
    <div class="contenedor">
        <div class="footer-grid">
            <div class="footer-columna">
                <h4>Servicios</h4>
                <ul class="footer-lista-servicios">
                    <li>
                        <img src="/assets/img/icon-arrow.svg" alt="" width="5" height="8">
                        <a href="/#servicios">Auditoría &amp; Compliance</a>
                    </li>
                    <li>
                        <img src="/assets/img/icon-arrow.svg" alt="" width="5" height="8">
                        <a href="/#servicios">Fiscal</a>
                    </li>
                    <li>
                        <img src="/assets/img/icon-arrow.svg" alt="" width="5" height="8">
                        <a href="/#servicios">Legal</a>
                    </li>
                    <li>
                        <img src="/assets/img/icon-arrow.svg" alt="" width="5" height="8">
                        <a href="/#servicios">Business Process Solutions</a>
                    </li>
                </ul>
            </div>

            <?php $contactoFooter = sitio_contacto(); ?>
            <div class="footer-columna">
                <h4>Canales de Atención</h4>
                <ul class="footer-lista-canales">
                    <li>
                        <img src="/assets/img/icon-footer-phone.svg" alt="" width="14" height="14">
                        <a href="<?= h($contactoFooter['telefono_href']) ?>">Tel: <?= h($contactoFooter['telefono_local']) ?></a>
                    </li>
                    <li>
                        <img src="/assets/img/icon-footer-mail.svg" alt="" width="15" height="12">
                        <a href="mailto:<?= h($contactoFooter['correo']) ?>"><?= h($contactoFooter['correo']) ?></a>
                    </li>
                    <li>
                        <img src="/assets/img/icon-footer-location.svg" alt="" width="12" height="15">
                        <span>División del Norte #505, Col. Emiliano Zapata, Coatzacoalcos, México</span>
                    </li>
                </ul>
            </div>

            <div class="footer-columna">
                <h4>Comunidad &amp; Acceso</h4>
                <p class="footer-comunidad-texto">Manténgase informado a través de nuestras redes sociales</p>
                <div class="footer-redes">
                    <a href="https://www.facebook.com/AFMAccounting" target="_blank" rel="noopener"
                        aria-label="Facebook">
                        <img src="/assets/img/icon-footer-facebook.svg" alt="" width="15" height="15">
                    </a>
                    <a href="https://www.instagram.com/afmaccouting" target="_blank" rel="noopener"
                        aria-label="Instagram">
                        <img src="/assets/img/icon-footer-instagram.svg" alt="" width="15" height="14">
                    </a>
                    <a href="<?= h($contactoFooter['whatsapp_href']) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
                        <img src="/assets/img/icon-footer-whatsapp.svg" alt="" width="15" height="15">
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-inferior">
            <p>© AFM Contadores y Consultores. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>
</body>

</html>