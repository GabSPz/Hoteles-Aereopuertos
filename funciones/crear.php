<?php
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/sesiones.php";
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

// Solo el administrador puede dar de alta habitaciones (también bloquea el acceso directo por URL)
validarAdmin();

function agregarHabitacion() {
    /* Procesa el formulario de alta con una o más imágenes.
       Devuelve null si no se envió el formulario, o array("tipo" => "exito"|"error", "texto" => mensaje). */
    if (superoLimitePost()) {
        return array("tipo" => "error", "texto" => "Los archivos enviados superan el tamaño máximo que permite el servidor.");
    }
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || leerTexto($_POST, "btn_agregar") !== "Guardar Habitación") {
        return null;
    }

    $ccodigo = strtoupper(leerTexto($_POST, "txt_codigo"));
    if (!preg_match('/^[A-Z0-9]{1,5}$/', $ccodigo)) {
        return array("tipo" => "error", "texto" => "El código debe ser alfanumérico y de máximo 5 caracteres.");
    }

    $adatos = leerFormularioHabitacion();
    $cerror = validarFormularioHabitacion($adatos);
    if ($cerror !== "") {
        return array("tipo" => "error", "texto" => $cerror);
    }

    $pconexion = null;
    $aimagenes = array();
    try {
        $pconexion = abrirConexion();

        // El código es único (incluye habitaciones dadas de baja)
        if (existeRegistro($pconexion, "SELECT id_habitacion FROM habitaciones WHERE codigo = ?", "s", array($ccodigo))) {
            return array("tipo" => "error", "texto" => "Ya existe una habitación con el código " . $ccodigo . ".");
        }

        // Se aceptan 0, 1 o varias imágenes; todas se validan antes de guardar cualquiera
        $aguardado = guardarImagenesHabitacion(normalizarArchivosSubidos($_FILES["fl_imagenes"] ?? null), $ccodigo);
        if ($aguardado["error"] !== "") {
            return array("tipo" => "error", "texto" => $aguardado["error"]);
        }
        $aimagenes = $aguardado["nombres"];

        mysqli_begin_transaction($pconexion);
        try {
            $csql = "INSERT INTO habitaciones"
                  . " (codigo, categoria, precio, capacidad, disponibles, superficie_m2, tipo_camas, descripcion, imagen)"
                  . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            ejecutarSentencia($pconexion, $csql, "ssdiiisss", array(
                $ccodigo,
                $adatos["categoria"],
                $adatos["precio"],
                $adatos["capacidad"],
                $adatos["disponibles"],
                $adatos["superficie"],
                $adatos["camas"],
                $adatos["descripcion"],
                $aimagenes[0] ?? null          // la primera imagen es la principal; NULL si no hay
            ));
            $nid_habitacion = (int)mysqli_insert_id($pconexion);

            foreach ($aimagenes as $nindice => $cnombre) {
                ejecutarSentencia(
                    $pconexion,
                    "INSERT INTO imagenes_habitacion (id_habitacion, nombre_archivo, es_principal) VALUES (?, ?, ?)",
                    "isi",
                    array($nid_habitacion, $cnombre, $nindice === 0 ? 1 : 0)
                );
            }
            mysqli_commit($pconexion);
        }
        catch (Throwable $e) {
            mysqli_rollback($pconexion);
            throw $e;
        }

        $ctexto_imagenes = empty($aimagenes) ? "sin imágenes (se mostrará la imagen de respaldo)" : "con " . textoImagenes(count($aimagenes));
        return array("tipo" => "exito", "texto" => "La habitación " . $ccodigo . " se registró con éxito " . $ctexto_imagenes . ".");
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al registrar habitación: " . $e->getMessage());
        // No deben quedar archivos huérfanos si la base de datos rechazó el alta
        foreach ($aimagenes as $cnombre) {
            eliminarImagenHabitacion($cnombre);
        }
        return array("tipo" => "error", "texto" => "No fue posible registrar la habitación. Inténtalo de nuevo.");
    }
    finally {
        cerrarConexion($pconexion);
    }
}
?>
