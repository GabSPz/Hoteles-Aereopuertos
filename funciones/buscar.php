<?php
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

function obtenerTerminoBusqueda() {
    // El término llega por GET (index.php y resultados.php) o por POST (compatibilidad); null si no se envió
    if (isset($_GET["termino"])) {
        return leerTexto($_GET, "termino");
    }
    if (isset($_POST["txt_termino"])) {
        return leerTexto($_POST, "txt_termino");
    }
    return null;
}

function escaparLike($ctexto) {
    // Escapa los comodines de LIKE para que se busquen como texto literal
    return addcslashes($ctexto, "\\%_");
}

function fechaHoraReporte() {
    // Fecha y hora de generación del reporte en español. Ej.: "1 de diciembre de 2026, 20:15 h"
    $ameses = array(1 => "enero", "febrero", "marzo", "abril", "mayo", "junio", "julio",
                    "agosto", "septiembre", "octubre", "noviembre", "diciembre");
    return date("j") . " de " . $ameses[(int)date("n")] . " de " . date("Y") . ", " . date("H:i") . " h";
}

function textoEncontradas($ntotal) {
    // "1 habitación encontrada" / "3 habitaciones encontradas"
    return textoHabitaciones($ntotal) . ((int)$ntotal === 1 ? " encontrada" : " encontradas");
}

function encabezadoReporte($ctermino, $ntotal) {
    // Encabezado formal del reporte: título, criterio, fecha de generación y total de resultados
    $chtml  = '<header class="reporte-encabezado">';
    $chtml .= '<p class="reporte-hotel">Hotel Terminal Aérea</p>';
    $chtml .= '<h2>Reporte de búsqueda de habitaciones y servicios</h2>';
    $chtml .= '<dl class="reporte-datos">';
    $chtml .= '<div><dt>Criterio buscado</dt><dd>«' . escapar($ctermino) . '»</dd></div>';
    $chtml .= '<div><dt>Fecha y hora de generación</dt><dd>' . escapar(fechaHoraReporte()) . '</dd></div>';
    $chtml .= '<div><dt>Total de resultados</dt><dd>' . escapar(textoEncontradas($ntotal)) . '</dd></div>';
    $chtml .= '</dl>';
    $chtml .= '</header>';
    return $chtml;
}

function filaReporte($ahabitacion, $amapa_imagenes) {
    // Una fila de la tabla del reporte (data-etiqueta permite mostrarla como ficha en pantallas angostas)
    $arutas = rutasImagenesHabitacion($amapa_imagenes, $ahabitacion);
    $cruta_imagen = $arutas[0];   // imagen principal (para la ventana emergente y el carrito)
    $catributos = atributosHabitacion($ahabitacion, $cruta_imagen);
    $ndisponibles = (int)$ahabitacion["disponibles"];

    $chtml  = '<tr class="resultado-fila">';
    $chtml .= '<td data-etiqueta="Código"><strong>' . escapar($ahabitacion["codigo"]) . '</strong></td>';
    $chtml .= '<td data-etiqueta="Habitación">'
            . '<img class="reporte-miniatura" src="' . escapar($cruta_imagen) . '" alt="' . escapar($ahabitacion["categoria"] . " " . $ahabitacion["codigo"]) . '"'
            . ' onerror="this.onerror=null;this.src=\'' . escapar(urlSitio("imagenes/habitaciones/sin_imagen.jpg")) . '\';">'
            . (count($arutas) > 1 ? '<small>' . escapar(textoImagenes(count($arutas))) . '</small>' : '')
            . '</td>';
    $chtml .= '<td data-etiqueta="Categoría">' . escapar($ahabitacion["categoria"]) . '</td>';
    $chtml .= '<td data-etiqueta="Capacidad">Hasta ' . escapar(textoPersonas($ahabitacion["capacidad"])) . '</td>';
    $chtml .= '<td data-etiqueta="Superficie y camas">' . (int)$ahabitacion["superficie_m2"] . ' m²<br><small>' . escapar($ahabitacion["tipo_camas"]) . '</small></td>';
    $chtml .= '<td data-etiqueta="Precio por noche" class="reporte-precio">$' . number_format((float)$ahabitacion["precio"], 2) . ' MXN</td>';
    $chtml .= '<td data-etiqueta="Disponibilidad">'
            . ($ndisponibles > 0
                ? '<span class="estado-disponible">' . escapar(textoHabitaciones($ndisponibles)) . ($ndisponibles === 1 ? ' disponible' : ' disponibles') . '</span>'
                : '<span class="estado-agotado">Sin disponibilidad</span>')
            . '</td>';
    $chtml .= '<td data-etiqueta="Acciones" class="no-imprimir"><div class="acciones-reporte">'
            . '<button type="button" class="btn btn-secundario btn-chico" data-detalles' . $catributos . '>Más detalles</button>'
            . '<button type="button" class="btn btn-primario btn-chico" data-agregar-carrito' . $catributos
            . ($ndisponibles > 0 ? '' : ' disabled') . '>Agregar al carrito</button>'
            . '</div></td>';
    $chtml .= '</tr>';
    return $chtml;
}

function buscarHabitaciones() {
    $ctermino = obtenerTerminoBusqueda();

    if ($ctermino === null) {
        return "<div class='alerta alerta-info'>Escribe un criterio en el buscador para generar el reporte de habitaciones.</div>";
    }

    // Dividir el término en palabras clave (máximo 10)
    $apalabras = array_slice(preg_split('/\s+/u', $ctermino, -1, PREG_SPLIT_NO_EMPTY) ?: array(), 0, 10);
    if (empty($apalabras)) {
        return "<div class='alerta alerta-error'>Por favor ingresa un término de búsqueda válido.</div>";
    }

    // Puntuación de relevancia con el término completo
    $ctipos = "sss";
    $aparametros = array($ctermino, escaparLike($ctermino) . "%", escaparLike($ctermino) . "%");

    // Cada palabra debe aparecer en el código, la categoría, las camas o la descripción
    $acondiciones = array();
    foreach ($apalabras as $cpalabra) {
        $acondiciones[] = "CONCAT_WS(' ', codigo, categoria, tipo_camas, descripcion) LIKE ?";
        $ctipos .= "s";
        $aparametros[] = "%" . escaparLike($cpalabra) . "%";
    }

    $csql = "SELECT id_habitacion, codigo, categoria, precio, capacidad, disponibles, superficie_m2, tipo_camas, descripcion, imagen,"
          . " CASE"
          . "   WHEN codigo = ? THEN 100"
          . "   WHEN categoria LIKE ? THEN 80"
          . "   WHEN descripcion LIKE ? THEN 60"
          . "   ELSE 1 END AS relevancia"
          . " FROM habitaciones"
          . " WHERE activo = 1 AND (" . implode(" AND ", $acondiciones) . ")"
          . " ORDER BY relevancia DESC, categoria, codigo";

    $pconexion = null;
    try {
        $pconexion = abrirConexion();
        $ahabitaciones = extraerRegistros($pconexion, $csql, $ctipos, $aparametros);
        $amapa_imagenes = empty($ahabitaciones) ? array() : consultarImagenesCatalogo($pconexion);
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error en la búsqueda: " . $e->getMessage());
        return "<div class='alerta alerta-error'>No fue posible realizar la búsqueda en este momento. Inténtalo más tarde.</div>";
    }
    finally {
        cerrarConexion($pconexion);
    }

    $ntotal = count($ahabitaciones);
    $ccontenido  = '<section class="reporte" aria-label="Reporte de búsqueda">';
    $ccontenido .= encabezadoReporte($ctermino, $ntotal);

    if ($ntotal === 0) {
        $ccontenido .= '<div class="reporte-vacio">';
        $ccontenido .= '<h3>No encontramos coincidencias</h3>';
        $ccontenido .= '<p>Intenta con palabras más generales como «Estándar», «Familiar» o «Ejecutiva».</p>';
        $ccontenido .= '</div></section>';
        return $ccontenido;
    }

    $ccontenido .= '<div class="tabla-responsiva">';
    $ccontenido .= '<table class="tabla tabla-reporte">';
    $ccontenido .= '<caption class="solo-lectores">Habitaciones que coinciden con «' . escapar($ctermino) . '»</caption>';
    $ccontenido .= '<thead><tr>'
                 . '<th scope="col">Código</th>'
                 . '<th scope="col">Habitación</th>'
                 . '<th scope="col">Categoría</th>'
                 . '<th scope="col">Capacidad</th>'
                 . '<th scope="col">Superficie y camas</th>'
                 . '<th scope="col">Precio por noche</th>'
                 . '<th scope="col">Disponibilidad</th>'
                 . '<th scope="col" class="no-imprimir">Acciones</th>'
                 . '</tr></thead><tbody>';
    foreach ($ahabitaciones as $ahabitacion) {
        $ccontenido .= filaReporte($ahabitacion, $amapa_imagenes);
    }
    $ccontenido .= '</tbody>';
    $ccontenido .= '<tfoot><tr><td colspan="8">Total: ' . escapar(textoEncontradas($ntotal))
                 . '. Precios por noche en pesos mexicanos (MXN).</td></tr></tfoot>';
    $ccontenido .= '</table></div></section>';

    return $ccontenido;
}
?>
