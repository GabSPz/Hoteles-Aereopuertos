<?php
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/sesiones.php";
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

// Solo el administrador puede editar habitaciones (también bloquea el acceso o POST directo por URL)
validarAdmin();

function elegirImagenPrincipal($cseleccion, $arestantes, $anuevas) {
    /* Decide qué imagen queda como principal después de la edición:
       1. La que el administrador marcó (una existente o "nueva" = la primera imagen subida).
       2. Si no marcó ninguna válida, la principal anterior si no se eliminó.
       3. Si no, la primera existente que quede, o la primera nueva.
       Devuelve array("id_imagen" => ..., "nombre_archivo" => ...) o null si no queda ninguna imagen. */
    if ($cseleccion === "nueva" && !empty($anuevas)) {
        return $anuevas[0];
    }
    if (ctype_digit($cseleccion)) {
        foreach ($arestantes as $aimagen) {
            if ((int)$aimagen["id_imagen"] === (int)$cseleccion) {
                return $aimagen;
            }
        }
    }
    foreach ($arestantes as $aimagen) {
        if ((int)$aimagen["es_principal"] === 1) {
            return $aimagen;
        }
    }
    return $arestantes[0] ?? ($anuevas[0] ?? null);
}

function editarHabitacion() {
    /* Procesa el formulario de edición: datos generales e imágenes (agregar, eliminar y elegir principal).
       Devuelve null si no se envió el formulario, o array("tipo" => "error", "texto" => mensaje).
       Si la edición es exitosa redirige al panel de administración.
       El identificador (id_habitacion) y el código NO se modifican. */
    if (superoLimitePost()) {
        return array("tipo" => "error", "texto" => "Los archivos enviados superan el tamaño máximo que permite el servidor.");
    }
    if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST" || leerTexto($_POST, "btn_editar") !== "Guardar Cambios") {
        return null;
    }

    $nid_habitacion = leerEntero($_POST, "hdn_id");
    if ($nid_habitacion === 0) {
        return array("tipo" => "error", "texto" => "La habitación indicada no es válida.");
    }

    $adatos = leerFormularioHabitacion();
    $cerror = validarFormularioHabitacion($adatos);
    if ($cerror !== "") {
        return array("tipo" => "error", "texto" => $cerror);
    }
    $aids_eliminar = leerListaEnteros($_POST, "chk_eliminar");
    $cprincipal = leerTexto($_POST, "rdo_principal");

    $pconexion = null;
    $anuevas_guardadas = array();
    $aarchivos_borrar = array();
    $lexito = false;
    try {
        $pconexion = abrirConexion();

        $aactual = extraerRegistro(
            $pconexion,
            "SELECT codigo, imagen FROM habitaciones WHERE id_habitacion = ? AND activo = 1",
            "i",
            array($nid_habitacion)
        );
        if (empty($aactual)) {
            return array("tipo" => "error", "texto" => "La habitación no existe o fue dada de baja.");
        }

        $aguardado = guardarImagenesHabitacion(normalizarArchivosSubidos($_FILES["fl_imagenes"] ?? null), $aactual["codigo"]);
        if ($aguardado["error"] !== "") {
            return array("tipo" => "error", "texto" => $aguardado["error"]);
        }
        $anuevas_guardadas = $aguardado["nombres"];

        mysqli_begin_transaction($pconexion);
        try {
            // 1. Datos generales (sin código ni identificador)
            $csql = "UPDATE habitaciones SET categoria = ?, precio = ?, capacidad = ?, disponibles = ?,"
                  . " superficie_m2 = ?, tipo_camas = ?, descripcion = ?"
                  . " WHERE id_habitacion = ? AND activo = 1";
            ejecutarSentencia($pconexion, $csql, "sdiiissi", array(
                $adatos["categoria"],
                $adatos["precio"],
                $adatos["capacidad"],
                $adatos["disponibles"],
                $adatos["superficie"],
                $adatos["camas"],
                $adatos["descripcion"],
                $nid_habitacion
            ));

            // 2. Imagen de versiones anteriores guardada solo en habitaciones.imagen: se registra en la tabla
            $aexistentes = consultarImagenesHabitacion($pconexion, $nid_habitacion);
            if (empty($aexistentes) && !empty($aactual["imagen"])) {
                ejecutarSentencia(
                    $pconexion,
                    "INSERT INTO imagenes_habitacion (id_habitacion, nombre_archivo, es_principal) VALUES (?, ?, 1)",
                    "is",
                    array($nid_habitacion, $aactual["imagen"])
                );
                $aexistentes = consultarImagenesHabitacion($pconexion, $nid_habitacion);
            }

            // 3. Eliminar las imágenes marcadas (solo si pertenecen a esta habitación)
            $arestantes = array();
            foreach ($aexistentes as $aimagen) {
                if (in_array((int)$aimagen["id_imagen"], $aids_eliminar, true)) {
                    ejecutarSentencia(
                        $pconexion,
                        "DELETE FROM imagenes_habitacion WHERE id_imagen = ? AND id_habitacion = ?",
                        "ii",
                        array((int)$aimagen["id_imagen"], $nid_habitacion)
                    );
                    $aarchivos_borrar[] = $aimagen["nombre_archivo"];
                }
                else {
                    $arestantes[] = $aimagen;
                }
            }

            // 4. Registrar las imágenes nuevas
            $anuevas = array();
            foreach ($anuevas_guardadas as $cnombre) {
                ejecutarSentencia(
                    $pconexion,
                    "INSERT INTO imagenes_habitacion (id_habitacion, nombre_archivo, es_principal) VALUES (?, ?, 0)",
                    "is",
                    array($nid_habitacion, $cnombre)
                );
                $anuevas[] = array("id_imagen" => (int)mysqli_insert_id($pconexion), "nombre_archivo" => $cnombre, "es_principal" => 0);
            }

            // 5. Imagen principal (una sola por habitación) y referencia rápida en habitaciones.imagen
            $aprincipal = elegirImagenPrincipal($cprincipal, $arestantes, $anuevas);
            ejecutarSentencia(
                $pconexion,
                "UPDATE imagenes_habitacion SET es_principal = (id_imagen = ?) WHERE id_habitacion = ?",
                "ii",
                array($aprincipal === null ? 0 : (int)$aprincipal["id_imagen"], $nid_habitacion)
            );
            ejecutarSentencia(
                $pconexion,
                "UPDATE habitaciones SET imagen = ? WHERE id_habitacion = ?",
                "si",
                array($aprincipal === null ? null : $aprincipal["nombre_archivo"], $nid_habitacion)
            );

            mysqli_commit($pconexion);
        }
        catch (Throwable $e) {
            mysqli_rollback($pconexion);
            throw $e;
        }

        // Los archivos físicos se borran solo después de confirmar el borrado en la base de datos
        foreach ($aarchivos_borrar as $cnombre) {
            eliminarImagenHabitacion($cnombre);
        }
        $lexito = true;
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al editar habitación: " . $e->getMessage());
        foreach ($anuevas_guardadas as $cnombre) {
            eliminarImagenHabitacion($cnombre);
        }
        return array("tipo" => "error", "texto" => "No fue posible guardar los cambios. Inténtalo de nuevo.");
    }
    finally {
        cerrarConexion($pconexion);
    }

    if ($lexito) {
        header("Location: " . $GLOBALS["raiz_sitio"] . "admin/gestionar_habitaciones.php?mensaje=editada");
        exit();
    }
    return null;
}
?>
