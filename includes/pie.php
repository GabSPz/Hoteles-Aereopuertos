<?php
/*
 * Plantilla común - pie de página de todas las vistas del sistema.
 *
 * Variable opcional que la página puede definir ANTES de incluir este archivo:
 *   $ascripts_pagina  Scripts propios, sin extensión. Ej.: array("modal", "carrusel").
 *
 * js/carrito.js (contador del carrito) y js/validaciones.js (validaciones y confirmaciones)
 * se cargan siempre, una sola vez.
 */
$ascripts_pagina = isset($ascripts_pagina) && is_array($ascripts_pagina) ? $ascripts_pagina : array();
$ascripts_plantilla = array_values(array_unique(array_merge(array("carrito", "validaciones"), $ascripts_pagina)));
?>
    </main>

    <footer class="pie">
        <div class="pie-contenido">
            <div>
                <p class="pie-titulo">Hotel Terminal Aérea</p>
                <p>Descanso y conexión a pasos de las terminales. Traslados al aeropuerto las 24 horas.</p>
            </div>
            <div>
                <p class="pie-titulo">Navegación</p>
                <ul class="pie-enlaces">
                    <li><a href="<?php echo escapar(urlSitio("index.php")); ?>">Inicio</a></li>
                    <li><a href="<?php echo escapar(urlSitio("resultados.php")); ?>">Buscar habitaciones</a></li>
                    <li><a href="<?php echo escapar(urlSitio("carrito.php")); ?>">Carrito de reservaciones</a></li>
                </ul>
            </div>
            <div>
                <p class="pie-titulo">Proyecto integrador</p>
                <p>Desarrollo Web · Equipo 3 · 2026</p>
            </div>
        </div>
    </footer>

    <?php foreach ($ascripts_plantilla as $cscript): ?>
    <script src="<?php echo escapar(urlSitio("js/" . basename($cscript) . ".js")); ?>"></script>
    <?php endforeach; ?>
</body>
</html>
