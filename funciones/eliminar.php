<?php
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/sesiones.php";
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

// Solo el administrador puede dar de baja habitaciones
validarAdmin();

/* Borrado lógico: la habitación se marca como inactiva (activo = 0).
   Así se conserva la integridad referencial con detalle_reservacion y el historial
   de reservaciones, y la habitación deja de aparecer en listados y búsquedas. */
$cmensaje = "no_encontrada";
$nid_habitacion = leerEntero($_GET, "id_habitacion");

if ($nid_habitacion > 0) {
    $pconexion = null;
    try {
        $pconexion = abrirConexion();
        $nfilas = ejecutarSentencia(
            $pconexion,
            "UPDATE habitaciones SET activo = 0 WHERE id_habitacion = ? AND activo = 1",
            "i",
            array($nid_habitacion)
        );
        $cmensaje = ($nfilas > 0) ? "eliminada" : "no_encontrada";
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al dar de baja la habitación: " . $e->getMessage());
        $cmensaje = "error_eliminar";
    }
    finally {
        cerrarConexion($pconexion);
    }
}

header("Location: " . $GLOBALS["raiz_sitio"] . "admin/gestionar_habitaciones.php?mensaje=" . $cmensaje);
exit();
?>
