<?php
include_once("config.inc.php");
include_once("funciones/sesiones.php");
include_once("funciones/listar.php");
//No se valida sesión en index.php ya que es una de las páginas accesibles sin iniciar sesión
asegurarSesion();
$sesion_activa = isset($_SESSION['cidusuario']);
$nombre_usuario = $_SESSION['cnombre_usuario'] ?? 'visitante';

$ctitulo_pagina = "Inicio";
$aestilos_pagina = array("index");
$cseccion_activa = "inicio";
include("includes/encabezado.php");
?>
        <section class="portada">
            <h1>¡Hola, <?php echo escapar($nombre_usuario); ?>!</h1>
            <p>Habitaciones silenciosas y cómodas a pasos de las terminales, ideales para escalas, vuelos matutinos y viajes de negocios.</p>
        </section>

        <?php if (!$sesion_activa): ?>
            <div class="alerta alerta-info">
                Estás navegando como <strong>visitante</strong>. <a href="<?php echo escapar(urlSitio("login.php")); ?>">Inicia sesión</a> para reservar.
            </div>
        <?php endif; ?>

        <?php /* Formulario para buscar habitaciones */ ?>
        <section class="buscador-principal" aria-labelledby="titulo-buscador">
            <h2 id="titulo-buscador">Encuentra tu habitación ideal</h2>
            <form id="form_busqueda" method="GET" action="<?php echo escapar(urlSitio("resultados.php")); ?>">
                <label for="termino" class="solo-lectores">Texto a buscar</label>
                <input type="text" id="termino" class="txt_busqueda" name="termino" maxlength="100" placeholder="Busca por código, categoría, camas o servicios..." required>
                <button type="submit" class="btn btn-primario">Buscar</button>
                <button type="reset" class="btn btn-cancelar">Cancelar</button>
            </form>
        </section>

        <section id="habitaciones" class="catalogo" aria-labelledby="titulo-catalogo">
            <h2 id="titulo-catalogo">Nuestras habitaciones</h2>
            <?php echo listarPorCategoria(); ?>
        </section>
<?php
$ascripts_pagina = array("modal", "carrusel", "galeria");
include("includes/pie.php");
?>
