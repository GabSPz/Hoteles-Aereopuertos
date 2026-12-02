<?php
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/sesiones.php";
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/habitaciones.php";

// Solo los usuarios registrados pueden reservar; los visitantes son enviados a iniciar sesión
validarSesion();

if (($_SERVER["REQUEST_METHOD"] ?? "") !== "POST") {
    header("Location: " . $GLOBALS["raiz_sitio"] . "carrito.php");
    exit();
}

// Errores de negocio cuyo mensaje se puede mostrar directamente al usuario
class ReservacionException extends Exception {}

//--------------------------------------------------------------
function validarFechaReservacion($cfecha) {
    // Devuelve un DateTime si la fecha tiene el formato AAAA-MM-DD y existe; null en otro caso
    $dfecha = DateTime::createFromFormat("!Y-m-d", $cfecha);
    return ($dfecha !== false && $dfecha->format("Y-m-d") === $cfecha) ? $dfecha : null;
}
//--------------------------------------------------------------
function leerCarritoReservacion($cjson) {
    /* Del carrito enviado por el navegador solo se toman el id de la habitación y la cantidad.
       Los precios y la disponibilidad se consultan siempre en la base de datos. */
    $aitems = json_decode($cjson, true);
    if (!is_array($aitems) || empty($aitems)) {
        throw new ReservacionException("Tu carrito está vacío. Agrega al menos una habitación antes de confirmar.");
    }

    $acantidades = array();
    foreach ($aitems as $aitem) {
        $nid = is_array($aitem) ? filter_var($aitem["id"] ?? null, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1))) : false;
        $ncantidad = is_array($aitem) ? filter_var($aitem["cantidad"] ?? null, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1, "max_range" => 50))) : false;
        if ($nid === false || $ncantidad === false) {
            throw new ReservacionException("El carrito contiene datos no válidos. Vacíalo y vuelve a agregar las habitaciones.");
        }
        $acantidades[$nid] = ($acantidades[$nid] ?? 0) + $ncantidad;
    }
    // Orden fijo de bloqueo para evitar interbloqueos entre reservaciones simultáneas
    ksort($acantidades);
    return $acantidades;
}
//--------------------------------------------------------------
function procesarReservacion() {
    // Devuelve array("comprobante" => ...) si la reservación se confirmó, o array("error" => mensaje)
    $pconexion = null;
    try {
        $cllegada = leerTexto($_POST, "fecha_checkin");
        $csalida = leerTexto($_POST, "fecha_checkout");
        $dllegada = validarFechaReservacion($cllegada);
        $dsalida = validarFechaReservacion($csalida);

        if ($dllegada === null || $dsalida === null) {
            throw new ReservacionException("Selecciona una fecha de llegada y una fecha de salida válidas.");
        }
        if ($dllegada < new DateTime("today")) {
            throw new ReservacionException("La fecha de llegada no puede ser anterior a hoy.");
        }
        if ($dsalida <= $dllegada) {
            throw new ReservacionException("La fecha de salida debe ser posterior a la fecha de llegada.");
        }
        $nnoches = (int)$dllegada->diff($dsalida)->days;
        if ($nnoches > 365) {
            throw new ReservacionException("La estancia no puede ser mayor a 365 noches.");
        }

        $acantidades = leerCarritoReservacion(leerTexto($_POST, "datos_reserva"));
        $nid_usuario = (int)($_SESSION["cidusuario"] ?? 0);

        $pconexion = abrirConexion();
        mysqli_begin_transaction($pconexion);

        try {
            // 1. Bloquear cada habitación y obtener su precio real y su disponibilidad
            $adetalle = array();
            $ntotal_noche = 0.0;
            foreach ($acantidades as $nid_habitacion => $ncantidad) {
                $ahabitacion = extraerRegistro(
                    $pconexion,
                    "SELECT id_habitacion, codigo, categoria, precio, disponibles FROM habitaciones"
                    . " WHERE id_habitacion = ? AND activo = 1 FOR UPDATE",
                    "i",
                    array($nid_habitacion)
                );
                if (empty($ahabitacion)) {
                    throw new ReservacionException("Una de las habitaciones de tu carrito ya no está disponible. Revisa tu carrito.");
                }
                if ((int)$ahabitacion["disponibles"] < $ncantidad) {
                    throw new ReservacionException(
                        "No hay suficiente disponibilidad para " . $ahabitacion["categoria"] . " - " . $ahabitacion["codigo"]
                        . " (quedan " . textoHabitaciones($ahabitacion["disponibles"]) . ")."
                    );
                }
                $nprecio = (float)$ahabitacion["precio"];
                $adetalle[] = array(
                    "id"        => $nid_habitacion,
                    "nombre"    => $ahabitacion["categoria"] . " - " . $ahabitacion["codigo"],
                    "cantidad"  => $ncantidad,
                    "precio"    => $nprecio,
                    "subtotal"  => $nprecio * $ncantidad
                );
                $ntotal_noche += $nprecio * $ncantidad;
            }
            $ntotal = round($ntotal_noche * $nnoches, 2);

            // 2. Encabezado de la reservación
            ejecutarSentencia(
                $pconexion,
                "INSERT INTO reservaciones (id_usuario, fecha_checkin, fecha_checkout, total, estado) VALUES (?, ?, ?, ?, 'aceptada')",
                "issd",
                array($nid_usuario, $cllegada, $csalida, $ntotal)
            );
            $nid_reservacion = (int)mysqli_insert_id($pconexion);

            // 3. Detalle de la reservación y descuento del inventario
            foreach ($adetalle as $aitem) {
                ejecutarSentencia(
                    $pconexion,
                    "INSERT INTO detalle_reservacion (id_reservacion, id_habitacion, cantidad, precio_unitario) VALUES (?, ?, ?, ?)",
                    "iiid",
                    array($nid_reservacion, $aitem["id"], $aitem["cantidad"], $aitem["precio"])
                );
                $nfilas = ejecutarSentencia(
                    $pconexion,
                    "UPDATE habitaciones SET disponibles = disponibles - ? WHERE id_habitacion = ? AND disponibles >= ?",
                    "iii",
                    array($aitem["cantidad"], $aitem["id"], $aitem["cantidad"])
                );
                if ($nfilas === 0) {
                    throw new ReservacionException("No hay suficiente disponibilidad para " . $aitem["nombre"] . ".");
                }
            }

            mysqli_commit($pconexion);
        }
        catch (Throwable $e) {
            // Si algo falla, se deshace toda la reservación
            mysqli_rollback($pconexion);
            throw $e;
        }

        // La reservación quedó registrada: se vacía la cookie del carrito
        setcookie("carrito_aeropuerto", "", array("expires" => time() - 3600, "path" => "/"));

        return array("comprobante" => array(
            "folio"        => $nid_reservacion,
            "llegada"      => $dllegada->format("d/m/Y"),
            "salida"       => $dsalida->format("d/m/Y"),
            "noches"       => $nnoches,
            "detalle"      => $adetalle,
            "total_noche"  => $ntotal_noche,
            "total"        => $ntotal
        ));
    }
    catch (ReservacionException $e) {
        return array("error" => $e->getMessage());
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al procesar la reservación: " . $e->getMessage());
        return array("error" => "Ocurrió un problema al registrar tu reservación. No se realizó ningún cargo; inténtalo de nuevo.");
    }
    finally {
        cerrarConexion($pconexion);
    }
}

$aresultado = procesarReservacion();
$acomprobante = $aresultado["comprobante"] ?? null;

// La respuesta (éxito o error) se muestra dentro de la plantilla común, con el menú visible
$ctitulo_pagina = $acomprobante ? "Reservación confirmada" : "Reservación no completada";
$aestilos_pagina = array("carrito");
$cseccion_activa = "reservaciones";
include __DIR__ . "/../includes/encabezado.php";
?>
        <?php if ($acomprobante): ?>
            <div class="titulo-pagina">
                <h1>¡Reservación confirmada!</h1>
            </div>
            <div class="alerta alerta-exito" role="status">
                Gracias por tu preferencia. Tu folio de reservación es <strong>#<?php echo (int)$acomprobante["folio"]; ?></strong>.
            </div>

            <div class="tabla-responsiva">
                <table class="tabla carrito">
                    <caption>Comprobante de la reservación #<?php echo (int)$acomprobante["folio"]; ?></caption>
                    <thead>
                        <tr>
                            <th scope="col">Habitación</th>
                            <th scope="col" class="centrado">Cantidad</th>
                            <th scope="col">Precio por noche</th>
                            <th scope="col">Subtotal por noche</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($acomprobante["detalle"] as $aitem): ?>
                            <tr>
                                <td><strong><?php echo escapar($aitem["nombre"]); ?></strong></td>
                                <td class="centrado"><?php echo (int)$aitem["cantidad"]; ?></td>
                                <td class="precio-unitario">$<?php echo number_format($aitem["precio"], 2); ?></td>
                                <td class="subtotal">$<?php echo number_format($aitem["subtotal"], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="3" class="derecha">Fecha de llegada:</td>
                            <td><?php echo escapar($acomprobante["llegada"]); ?></td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" class="derecha">Fecha de salida:</td>
                            <td><?php echo escapar($acomprobante["salida"]); ?></td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" class="derecha">Noches de estancia:</td>
                            <td><?php echo (int)$acomprobante["noches"]; ?></td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="3" class="derecha"><strong>Total por noche:</strong></td>
                            <td><strong>$<?php echo number_format($acomprobante["total_noche"], 2); ?></strong></td>
                        </tr>
                        <tr class="total-row total-final">
                            <td colspan="3" class="derecha"><strong>Total pagado:</strong></td>
                            <td><strong>$<?php echo number_format($acomprobante["total"], 2); ?> MXN</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="acciones-pagina">
                <button type="button" class="btn btn-secundario" data-imprimir>Imprimir comprobante</button>
                <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-primario">Volver al inicio</a>
            </div>
        <?php else: ?>
            <div class="titulo-pagina">
                <h1>No fue posible completar la reservación</h1>
            </div>
            <div class="alerta alerta-error" role="alert">
                <p><?php echo escapar($aresultado["error"] ?? "Ocurrió un error inesperado."); ?></p>
                <p>No se realizó ningún cargo. Puedes revisar tu carrito e intentarlo de nuevo.</p>
            </div>
            <div class="acciones-pagina">
                <a href="<?php echo escapar(urlSitio("carrito.php")); ?>" class="btn btn-primario">Volver al carrito</a>
                <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-cancelar">Ir al inicio</a>
            </div>
        <?php endif; ?>
<?php
include __DIR__ . "/../includes/pie.php";
?>
