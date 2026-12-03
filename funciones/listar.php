<?php
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

//Listado público de habitaciones agrupado por las categorías oficiales
function listarPorCategoria() {
    $ccontenido = "";
    $pconexion = null;

    try {
        $pconexion = abrirConexion();

        $csql = "SELECT id_habitacion, codigo, categoria, precio, capacidad, disponibles, superficie_m2, tipo_camas, descripcion, imagen"
              . " FROM habitaciones WHERE activo = 1 AND categoria = ?"
              . " ORDER BY precio, codigo";

        // Todas las imágenes de las habitaciones activas en una sola consulta
        $amapa_imagenes = consultarImagenesCatalogo($pconexion);

        foreach (obtenerCategorias() as $ccategoria) {
            $ahabitaciones = extraerRegistros($pconexion, $csql, "s", array($ccategoria));

            // Cada categoría tiene su ancla para los enlaces del menú "Habitaciones"
            $ccontenido .= '<section class="categoria-section" id="' . idCategoria($ccategoria) . '">';
            $ccontenido .= '<h3 class="categoria-titulo">' . escapar($ccategoria)
                         . ' <span class="categoria-conteo">' . escapar(textoHabitaciones(count($ahabitaciones))) . '</span></h3>';

            if (empty($ahabitaciones)) {
                $ccontenido .= '<p class="alerta alerta-info">Por el momento no hay habitaciones disponibles en esta categoría.</p>';
                $ccontenido .= '</section>';
                continue;
            }

            $ccontenido .= '<div class="carrusel-wrapper">';
            $ccontenido .= '<button type="button" class="carrusel-btn btn-prev" aria-label="Habitaciones anteriores">&#10094;</button>';
            $ccontenido .= '<div class="carrusel-track-container">';
            $ccontenido .= '<div class="carrusel-track">';

            foreach ($ahabitaciones as $adatos) {
                $arutas = rutasImagenesHabitacion($amapa_imagenes, $adatos);
                $cruta_imagen = $arutas[0];   // imagen principal (para la ventana emergente y el carrito)
                $catributos = atributosHabitacion($adatos, $cruta_imagen);

                $ccontenido .= '<article class="habitacion-card">';
                // Imágenes (con flechas y contador si la habitación tiene más de una foto)
                $ccontenido .= htmlGaleria($arutas, $ccategoria . " " . $adatos["codigo"], "card-imagen");
                // Información
                $ccontenido .= '<div class="card-info">';
                $ccontenido .= '<h4>' . escapar($ccategoria) . ' <span class="card-codigo">' . escapar($adatos["codigo"]) . '</span></h4>';
                $ccontenido .= '<p class="card-precio">$' . number_format((float)$adatos["precio"], 2) . ' <small>MXN por noche</small></p>';
                $ccontenido .= '<ul class="card-datos">';
                $ccontenido .= '<li><strong>Superficie:</strong> ' . (int)$adatos["superficie_m2"] . ' m²</li>';
                $ccontenido .= '<li><strong>Capacidad:</strong> hasta ' . escapar(textoPersonas($adatos["capacidad"])) . '</li>';
                $ccontenido .= '<li><strong>Camas:</strong> ' . escapar($adatos["tipo_camas"]) . '</li>';
                $ccontenido .= '<li><strong>Disponibilidad:</strong> ' . escapar(textoHabitaciones($adatos["disponibles"]))
                             . ((int)$adatos["disponibles"] === 1 ? ' disponible' : ' disponibles') . '</li>';
                $ccontenido .= '</ul>';
                $ccontenido .= '<p class="card-desc">' . escapar($adatos["descripcion"]) . '</p>';
                // Botones: los datos viajan en atributos data-* (sin concatenar cadenas en onclick)
                $ccontenido .= '<div class="card-actions">';
                $ccontenido .= '<button type="button" class="btn btn-secundario" data-detalles' . $catributos . '>Más detalles</button>';
                $ccontenido .= '<button type="button" class="btn btn-primario" data-agregar-carrito' . $catributos . '>Agregar al carrito</button>';
                $ccontenido .= '</div>';
                $ccontenido .= '</div>';
                $ccontenido .= '</article>';
            }

            $ccontenido .= '</div>';
            $ccontenido .= '</div>';
            $ccontenido .= '<button type="button" class="carrusel-btn btn-next" aria-label="Habitaciones siguientes">&#10095;</button>';
            $ccontenido .= '</div>';
            $ccontenido .= '</section>';
        }
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al listar habitaciones: " . $e->getMessage());
        return "<div class='alerta alerta-error'>No fue posible cargar el catálogo de habitaciones. Inténtalo más tarde.</div>";
    }
    finally {
        cerrarConexion($pconexion);
    }

    return $ccontenido;
}

// Listado para el panel de administración, agrupado por las 5 categorías oficiales
function listarHabitacionesAdmin() {
    $pconexion = null;
    $ncolumnas = 15;

    try {
        $pconexion = abrirConexion();
        // Solo habitaciones activas, ordenadas por precio y código dentro de cada categoría
        $ahabitaciones = extraerRegistros(
            $pconexion,
            "SELECT id_habitacion, codigo, categoria, precio, capacidad, disponibles, descripcion, imagen"
            . " FROM habitaciones WHERE activo = 1 ORDER BY categoria, precio, codigo"
        );
        $amapa_imagenes = consultarImagenesCatalogo($pconexion);
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al listar habitaciones (administración): " . $e->getMessage());
        return "<tr><td colspan=\"" . $ncolumnas . "\" class=\"centrado\">No fue posible cargar las habitaciones. Inténtalo más tarde.</td></tr>";
    }
    finally {
        cerrarConexion($pconexion);
    }

    // Agrupar en el orden oficial de las categorías
    $agrupos = array();
    foreach (obtenerCategorias() as $ccategoria) {
        $agrupos[$ccategoria] = array();
    }
    foreach ($ahabitaciones as $adatos) {
        $agrupos[$adatos["categoria"]][] = $adatos;
    }

    $crespaldo = rutaImagenHabitacion("");
    $ccontenido = "";
    foreach ($agrupos as $ccategoria => $alista) {
        // Encabezado visible de la categoría
        $ccontenido .= "<tr class=\"categoria-encabezado\"><th colspan=\"" . $ncolumnas . "\">"
                     . escapar($ccategoria) . " <span class=\"categoria-conteo\">(" . escapar(textoHabitaciones(count($alista))) . ")</span></th></tr>";

        if (empty($alista)) {
            $ccontenido .= "<tr><td colspan=\"" . $ncolumnas . "\" class=\"categoria-vacia\">No hay habitaciones registradas en esta categoría.</td></tr>";
            continue;
        }

        foreach ($alista as $adatos) {
            $nid = (int)$adatos["id_habitacion"];
            $arutas = rutasImagenesHabitacion($amapa_imagenes, $adatos);
            $nfotos = ($arutas[0] === $crespaldo) ? 0 : count($arutas);

            $ccontenido .= "<tr>";
            $ccontenido .= "<td class=\"centrado\">" . escapar($adatos["codigo"]) . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td>" . escapar($adatos["categoria"]) . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td>$" . number_format((float)$adatos["precio"], 2) . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td class=\"centrado\">" . (int)$adatos["capacidad"] . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td class=\"centrado\">" . (int)$adatos["disponibles"] . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td><img src=\"" . escapar($arutas[0]) . "\" alt=\"Imagen principal de la habitación " . escapar($adatos["codigo"]) . "\" width=\"100\""
                         .  " onerror=\"this.onerror=null;this.src='" . escapar(urlSitio("imagenes/habitaciones/sin_imagen.jpg")) . "';\">"
                         . "<br><small>" . ($nfotos === 0 ? "Sin imágenes" : escapar(textoImagenes($nfotos))) . "</small></td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td>" . escapar($adatos["descripcion"]) . "</td>";
            $ccontenido .= "<td class=\"separador\"></td>";
            $ccontenido .= "<td class=\"acciones\"><div class=\"grupo-iconos\">";
            $ccontenido .= "<a href=\"" . escapar(urlSitio("admin/editar_habitacion.php?id_habitacion=" . $nid)) . "\" class=\"btn-icono btn-icono-editar\""
                         . " title=\"Editar la habitación " . escapar($adatos["codigo"]) . "\" aria-label=\"Editar la habitación " . escapar($adatos["codigo"]) . "\">";
            $ccontenido .= "<img src=\"" . escapar(urlSitio("imagenes/editar.svg")) . "\" class=\"icono-accion\" width=\"20\" height=\"20\" alt=\"\"></a>";
            $ccontenido .= "<a href=\"" . escapar(urlSitio("funciones/eliminar.php?id_habitacion=" . $nid)) . "\" class=\"btn-icono btn-icono-eliminar\""
                         . " title=\"Eliminar la habitación " . escapar($adatos["codigo"]) . "\" aria-label=\"Eliminar la habitación " . escapar($adatos["codigo"]) . "\""
                         . " data-confirmar=\"" . escapar("¿Estás seguro de que deseas eliminar la habitación " . $adatos["codigo"] . "? Dejará de mostrarse en el catálogo.") . "\">";
            $ccontenido .= "<img src=\"" . escapar(urlSitio("imagenes/borrar.svg")) . "\" class=\"icono-accion\" width=\"20\" height=\"20\" alt=\"\"></a>";
            $ccontenido .= "</div></td>";
            $ccontenido .= "</tr>";
        }
    }

    return $ccontenido;
}
?>
