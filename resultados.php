<?php
include_once("config.inc.php");
include_once("funciones/sesiones.php");
include_once("funciones/buscar.php");
//No se valida sesión en resultados.php ya que es una de las páginas accesibles sin iniciar sesión
asegurarSesion();
$sesion_activa = isset($_SESSION['cidusuario']);

// Término buscado; siempre es texto
$termino_busqueda = obtenerTerminoBusqueda() ?? "";

$ctitulo_pagina = $termino_busqueda === "" ? "Buscar habitaciones" : "Reporte: " . $termino_busqueda;
$aestilos_pagina = array("resultados");
$cseccion_activa = "reservaciones";
include("includes/encabezado.php");
?>
        <div class="titulo-pagina no-imprimir">
            <h1>Buscar habitaciones</h1>
        </div>

        <?php if (!$sesion_activa): ?>
            <div class="alerta alerta-info no-imprimir">
                Recuerda <a href="<?php echo escapar(urlSitio("login.php")); ?>">iniciar sesión</a> para completar tu reservación.
            </div>
        <?php endif; ?>

        <section class="buscador-principal no-imprimir" aria-label="Nueva búsqueda">
            <form method="GET" action="<?php echo escapar(urlSitio("resultados.php")); ?>" id="form_busqueda">
                <label for="termino" class="solo-lectores">Texto a buscar</label>
                <input type="text" id="termino" class="txt_busqueda" name="termino" maxlength="100" value="<?php echo escapar($termino_busqueda); ?>" placeholder="Busca por código, categoría, camas o servicios..." required>
                <button type="submit" class="btn btn-primario">Buscar</button>
                <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-cancelar">Cancelar</a>
            </form>
        </section>

        <?php echo buscarHabitaciones(); ?>

        <?php if ($termino_busqueda !== ""): ?>
            <div class="acciones-pagina no-imprimir">
                <button type="button" class="btn btn-secundario" data-imprimir>Imprimir reporte</button>
                <a href="<?php echo escapar(urlSitio("resultados.php")); ?>" class="btn btn-cancelar">Nueva búsqueda</a>
                <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-cancelar">Cancelar y volver al inicio</a>
            </div>
        <?php endif; ?>
<?php
$ascripts_pagina = array("modal");
include("includes/pie.php");
?>
