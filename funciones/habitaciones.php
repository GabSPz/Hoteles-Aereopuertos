<?php
/*
 * Funciones de apoyo del catálogo de habitaciones:
 * categorías oficiales, lectura y validación de formularios, manejo de imágenes
 * y escape seguro de datos para HTML y JavaScript.
 */
include_once __DIR__ . "/acceso_bd.php";

//--------------------------------------------------------------
function obtenerCategorias() {
    // Categorías oficiales del catálogo (en el orden en que se muestran)
    return array(
        "Habitación Estándar",
        "Habitación de Lujo",
        "Ejecutiva de Negocios",
        "Habitación Familiar",
        "Habitación Principal"
    );
}
//--------------------------------------------------------------
function escapar($valor) {
    // Escapa un valor para imprimirlo de forma segura dentro de HTML
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}
//--------------------------------------------------------------
function argumentoJs($valor) {
    // Convierte un valor PHP en un argumento JavaScript seguro dentro de un atributo onclick
    return escapar(json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));
}
//--------------------------------------------------------------
function textoPersonas($ncapacidad) {
    // Concordancia singular / plural
    $ncapacidad = (int)$ncapacidad;
    return $ncapacidad . ($ncapacidad === 1 ? " persona" : " personas");
}
//--------------------------------------------------------------
function textoHabitaciones($ncantidad) {
    $ncantidad = (int)$ncantidad;
    return $ncantidad . ($ncantidad === 1 ? " habitación" : " habitaciones");
}
//--------------------------------------------------------------
function urlSitio($cruta = "") {
    // URL absoluta dentro del sitio, construida siempre desde $GLOBALS["raiz_sitio"]
    return $GLOBALS["raiz_sitio"] . ltrim((string)$cruta, "/");
}
//--------------------------------------------------------------
function idCategoria($ccategoria) {
    // Ancla HTML de cada categoría oficial (usada por el menú "Habitaciones")
    $nposicion = array_search($ccategoria, obtenerCategorias(), true);
    return "categoria-" . ($nposicion === false ? 0 : $nposicion + 1);
}
//--------------------------------------------------------------
function atributosHabitacion($adatos, $cruta_imagen) {
    /* Datos de una habitación como atributos data-* escapados con htmlspecialchars.
       Los leen js/modal.js ("Más detalles") y js/carrito.js ("Agregar al carrito"),
       así una comilla en la descripción nunca rompe el JavaScript. */
    $avalores = array(
        "id"          => (int)$adatos["id_habitacion"],
        "codigo"      => $adatos["codigo"],
        "categoria"   => $adatos["categoria"],
        "precio"      => number_format((float)$adatos["precio"], 2, ".", ""),
        "capacidad"   => (int)$adatos["capacidad"],
        "disponibles" => (int)$adatos["disponibles"],
        "superficie"  => (int)($adatos["superficie_m2"] ?? 0),
        "camas"       => $adatos["tipo_camas"] ?? "",
        "descripcion" => $adatos["descripcion"] ?? "",
        "imagen"      => $cruta_imagen
    );
    $catributos = "";
    foreach ($avalores as $cclave => $valor) {
        $catributos .= ' data-' . $cclave . '="' . htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8") . '"';
    }
    return $catributos;
}
//--------------------------------------------------------------
function rutaImagenHabitacion($cnombre_imagen, $cprefijo = null) {
    // URL de una imagen de habitación (desde raiz_sitio); usa la imagen de respaldo si no existe
    $cprefijo = $cprefijo ?? $GLOBALS["raiz_sitio"];
    $cnombre = trim((string)$cnombre_imagen);
    if ($cnombre === "" || !is_file(__DIR__ . "/../imagenes/habitaciones/" . basename($cnombre))) {
        $cnombre = "sin_imagen.jpg";
    }
    return $cprefijo . "imagenes/habitaciones/" . basename($cnombre);
}
//--------------------------------------------------------------
function leerTexto($aorigen, $cclave) {
    // Lee un campo de texto de $_POST / $_GET sin generar avisos si falta o no es texto
    return is_string($aorigen[$cclave] ?? null) ? trim($aorigen[$cclave]) : "";
}
//--------------------------------------------------------------
function leerEntero($aorigen, $cclave) {
    // Lee un identificador entero positivo; devuelve 0 si falta o no es válido
    $nvalor = filter_var($aorigen[$cclave] ?? null, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
    return $nvalor === false ? 0 : $nvalor;
}
//--------------------------------------------------------------
function leerFormularioHabitacion() {
    // Lee los campos comunes de los formularios de alta y edición
    return array(
        "categoria"   => leerTexto($_POST, "slct_categoria"),
        "precio"      => filter_var(leerTexto($_POST, "txt_precio"), FILTER_VALIDATE_FLOAT),
        "capacidad"   => filter_var(leerTexto($_POST, "txt_capacidad"), FILTER_VALIDATE_INT),
        "disponibles" => filter_var(leerTexto($_POST, "txt_disponibles"), FILTER_VALIDATE_INT),
        "superficie"  => filter_var(leerTexto($_POST, "txt_superficie"), FILTER_VALIDATE_INT),
        "camas"       => leerTexto($_POST, "txt_camas"),
        "descripcion" => leerTexto($_POST, "txt_descripcion")
    );
}
//--------------------------------------------------------------
function validarFormularioHabitacion($adatos) {
    // Devuelve el primer error encontrado, o una cadena vacía si todo es válido
    if (!in_array($adatos["categoria"], obtenerCategorias(), true)) {
        return "Selecciona una categoría válida.";
    }
    if ($adatos["precio"] === false || $adatos["precio"] <= 0 || $adatos["precio"] > 999999) {
        return "El precio por noche debe ser un número mayor a 0.";
    }
    if ($adatos["capacidad"] === false || $adatos["capacidad"] < 1 || $adatos["capacidad"] > 10) {
        return "La capacidad debe ser un número entero entre 1 y 10 personas.";
    }
    if ($adatos["disponibles"] === false || $adatos["disponibles"] < 0 || $adatos["disponibles"] > 999) {
        return "El número de habitaciones disponibles debe ser un entero entre 0 y 999.";
    }
    if ($adatos["superficie"] === false || $adatos["superficie"] < 1 || $adatos["superficie"] > 500) {
        return "La superficie debe ser un número entero entre 1 y 500 m².";
    }
    if (mb_strlen($adatos["camas"], "UTF-8") < 3 || mb_strlen($adatos["camas"], "UTF-8") > 100) {
        return "Indica el tipo de camas (entre 3 y 100 caracteres).";
    }
    if (mb_strlen($adatos["descripcion"], "UTF-8") < 10 || mb_strlen($adatos["descripcion"], "UTF-8") > 2000) {
        return "La descripción debe tener entre 10 y 2000 caracteres.";
    }
    return "";
}
//--------------------------------------------------------------
function leerListaEnteros($aorigen, $cclave) {
    // Lee una lista de identificadores (por ejemplo, casillas chk_eliminar[]) sin generar avisos
    $alista = array();
    if (isset($aorigen[$cclave]) && is_array($aorigen[$cclave])) {
        foreach ($aorigen[$cclave] as $valor) {
            $nvalor = filter_var($valor, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
            if ($nvalor !== false) {
                $alista[$nvalor] = $nvalor;
            }
        }
    }
    return array_values($alista);
}
//--------------------------------------------------------------
function textoImagenes($ncantidad) {
    $ncantidad = (int)$ncantidad;
    return $ncantidad . ($ncantidad === 1 ? " imagen" : " imágenes");
}
//--------------------------------------------------------------
function superoLimitePost() {
    /* Si el envío supera post_max_size, PHP descarta $_POST y $_FILES sin avisar:
       se detecta para mostrar un mensaje claro en lugar de ignorar el formulario. */
    return ($_SERVER["REQUEST_METHOD"] ?? "") === "POST"
        && empty($_POST) && empty($_FILES)
        && (int)($_SERVER["CONTENT_LENGTH"] ?? 0) > 0;
}
//--------------------------------------------------------------
// Límites de las imágenes de habitaciones (deben coincidir con js/validaciones.js)
const MAX_IMAGENES_POR_ENVIO = 10;
const MAX_BYTES_IMAGEN = 2097152; // 2 MB

function normalizarArchivosSubidos($aentrada) {
    /* Convierte $_FILES["fl_imagenes"] (input con atributo multiple) en una lista de archivos
       con la forma name / tmp_name / error / size. Omite los campos vacíos (0 imágenes). */
    $alista = array();
    if (!is_array($aentrada) || !isset($aentrada["name"])) {
        return $alista;
    }
    if (!is_array($aentrada["name"])) {
        // Por compatibilidad: un solo archivo sin []
        $aentrada = array(
            "name" => array($aentrada["name"]), "tmp_name" => array($aentrada["tmp_name"] ?? ""),
            "error" => array($aentrada["error"] ?? UPLOAD_ERR_NO_FILE), "size" => array($aentrada["size"] ?? 0)
        );
    }
    foreach ($aentrada["name"] as $nindice => $cnombre) {
        $nerror = $aentrada["error"][$nindice] ?? UPLOAD_ERR_NO_FILE;
        if (!is_string($cnombre) || !is_int($nerror) || $nerror === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $alista[] = array(
            "name"     => $cnombre,
            "tmp_name" => is_string($aentrada["tmp_name"][$nindice] ?? null) ? $aentrada["tmp_name"][$nindice] : "",
            "error"    => $nerror,
            "size"     => (int)($aentrada["size"][$nindice] ?? 0)
        );
    }
    return $alista;
}
//--------------------------------------------------------------
function validarArchivoImagen($aarchivo) {
    // Devuelve array("extension" => ext. normalizada, "error" => mensaje o cadena vacía)
    $cnombre = $aarchivo["name"];
    if ($aarchivo["error"] === UPLOAD_ERR_INI_SIZE || $aarchivo["error"] === UPLOAD_ERR_FORM_SIZE
        || $aarchivo["size"] > MAX_BYTES_IMAGEN) {
        return array("extension" => "", "error" => "La imagen «" . $cnombre . "» supera el tamaño permitido (2 MB).");
    }
    if ($aarchivo["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($aarchivo["tmp_name"])) {
        return array("extension" => "", "error" => "No fue posible recibir la imagen «" . $cnombre . "». Inténtalo de nuevo.");
    }

    $aextensiones = array("jpg" => "jpg", "jpeg" => "jpg", "png" => "png", "webp" => "webp");
    $cextension = strtolower(pathinfo($cnombre, PATHINFO_EXTENSION));
    // Se verifica el contenido real del archivo, no solo su nombre
    $ainfo = @getimagesize($aarchivo["tmp_name"]);
    $atipos_validos = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP);

    if (!isset($aextensiones[$cextension]) || $ainfo === false || !in_array($ainfo[2], $atipos_validos, true)) {
        return array("extension" => "", "error" => "El archivo «" . $cnombre . "» no es válido. Solo se permiten imágenes JPG, PNG o WEBP.");
    }
    return array("extension" => $aextensiones[$cextension], "error" => "");
}
//--------------------------------------------------------------
function guardarImagenesHabitacion($aarchivos, $ccodigo) {
    /* Valida TODAS las imágenes y, solo si todas son válidas, las guarda en imagenes/habitaciones/.
       Devuelve array("nombres" => lista de archivos guardados (vacía si no se subió ninguna),
                      "error"   => mensaje de error o cadena vacía). */
    $aresultado = array("nombres" => array(), "error" => "");
    if (empty($aarchivos)) {
        return $aresultado;
    }
    if (count($aarchivos) > MAX_IMAGENES_POR_ENVIO) {
        $aresultado["error"] = "Puedes subir como máximo " . MAX_IMAGENES_POR_ENVIO . " imágenes a la vez.";
        return $aresultado;
    }

    $aextensiones = array();
    foreach ($aarchivos as $aarchivo) {
        $avalidacion = validarArchivoImagen($aarchivo);
        if ($avalidacion["error"] !== "") {
            $aresultado["error"] = $avalidacion["error"];
            return $aresultado;
        }
        $aextensiones[] = $avalidacion["extension"];
    }

    $ccarpeta = __DIR__ . "/../imagenes/habitaciones/";
    if (!is_dir($ccarpeta)) {
        mkdir($ccarpeta, 0755, true);
    }

    $cbase = "hab_" . preg_replace('/[^A-Z0-9]/', '', strtoupper($ccodigo)) . "_" . date("YmdHis");
    foreach ($aarchivos as $nindice => $aarchivo) {
        $cnombre = $cbase . "_" . ($nindice + 1) . "_" . bin2hex(random_bytes(3)) . "." . $aextensiones[$nindice];
        if (!move_uploaded_file($aarchivo["tmp_name"], $ccarpeta . $cnombre)) {
            // Se revierten las imágenes ya guardadas de este envío
            foreach ($aresultado["nombres"] as $cguardada) {
                eliminarImagenHabitacion($cguardada);
            }
            return array("nombres" => array(), "error" => "No fue posible guardar las imágenes en el servidor.");
        }
        $aresultado["nombres"][] = $cnombre;
    }
    return $aresultado;
}
//--------------------------------------------------------------
function consultarImagenesHabitacion($pconexion, $nid_habitacion) {
    // Imágenes registradas de una habitación; la principal primero
    return extraerRegistros(
        $pconexion,
        "SELECT id_imagen, nombre_archivo, es_principal FROM imagenes_habitacion"
        . " WHERE id_habitacion = ? ORDER BY es_principal DESC, id_imagen",
        "i",
        array((int)$nid_habitacion)
    );
}
//--------------------------------------------------------------
function consultarImagenesCatalogo($pconexion) {
    // Mapa id_habitacion => lista de archivos (principal primero) de todas las habitaciones activas
    $afilas = extraerRegistros(
        $pconexion,
        "SELECT i.id_habitacion, i.nombre_archivo FROM imagenes_habitacion i"
        . " INNER JOIN habitaciones h ON h.id_habitacion = i.id_habitacion"
        . " WHERE h.activo = 1 ORDER BY i.id_habitacion, i.es_principal DESC, i.id_imagen"
    );
    $amapa = array();
    foreach ($afilas as $afila) {
        $amapa[(int)$afila["id_habitacion"]][] = $afila["nombre_archivo"];
    }
    return $amapa;
}
//--------------------------------------------------------------
function rutasImagenesHabitacion($amapa_imagenes, $adatos, $cprefijo = null) {
    /* Rutas de todas las imágenes existentes de una habitación (principal primero).
       Si no tiene ninguna, devuelve solo la imagen de respaldo sin_imagen.jpg. */
    $anombres = $amapa_imagenes[(int)$adatos["id_habitacion"]] ?? array();
    if (empty($anombres) && !empty($adatos["imagen"])) {
        $anombres = array($adatos["imagen"]);
    }
    $arutas = array();
    $crespaldo = rutaImagenHabitacion("", $cprefijo);
    foreach ($anombres as $cnombre) {
        $cruta = rutaImagenHabitacion($cnombre, $cprefijo);
        if ($cruta !== $crespaldo) {
            $arutas[] = $cruta;
        }
    }
    return empty($arutas) ? array($crespaldo) : $arutas;
}
//--------------------------------------------------------------
function htmlGaleria($arutas, $calt, $cclase) {
    /* Visor de fotos de una tarjeta. Con más de una foto agrega flechas y contador,
       que js/galeria.js hace funcionar. Todas las imágenes tienen respaldo onerror. */
    $ntotal = count($arutas);
    $chtml = '<div class="' . $cclase . ' galeria"' . ($ntotal > 1 ? ' data-galeria' : '') . '>';
    foreach ($arutas as $nindice => $cruta) {
        $calt_foto = $calt . ($ntotal > 1 ? " (foto " . ($nindice + 1) . " de " . $ntotal . ")" : "");
        $chtml .= '<img src="' . escapar($cruta) . '" alt="' . escapar($calt_foto) . '"'
                . ' class="galeria-foto' . ($nindice === 0 ? ' activa' : '') . '"'
                . ($nindice > 0 ? ' loading="lazy"' : '')
                . ' onerror="this.onerror=null;this.src=\'' . escapar(urlSitio("imagenes/habitaciones/sin_imagen.jpg")) . '\';">';
    }
    if ($ntotal > 1) {
        $chtml .= '<button type="button" class="galeria-btn galeria-anterior" aria-label="Foto anterior">&#10094;</button>';
        $chtml .= '<button type="button" class="galeria-btn galeria-siguiente" aria-label="Foto siguiente">&#10095;</button>';
        $chtml .= '<span class="galeria-contador">1 / ' . $ntotal . '</span>';
    }
    return $chtml . '</div>';
}
//--------------------------------------------------------------
function eliminarImagenHabitacion($cnombre_imagen) {
    // Borra el archivo físico de una imagen (nunca la imagen de respaldo)
    $cnombre = basename(trim((string)$cnombre_imagen));
    if ($cnombre === "" || $cnombre === "sin_imagen.jpg") {
        return;
    }
    $cruta = __DIR__ . "/../imagenes/habitaciones/" . $cnombre;
    if (is_file($cruta)) {
        unlink($cruta);
    }
}
?>
