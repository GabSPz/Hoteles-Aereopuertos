<?php
include_once("config.inc.php");
include_once("funciones/sesiones.php");

asegurarSesion();
$sesion_activa = isset($_SESSION['cidusuario']);

$ctitulo_pagina = "Carrito de reservaciones";
$aestilos_pagina = array("carrito");
$cseccion_activa = "reservaciones";
include("includes/encabezado.php");
?>
        <div class="titulo-pagina">
            <h1>Carrito de reservaciones</h1>
            <a href="<?php echo escapar(urlSitio("index.php#habitaciones")); ?>" class="btn btn-cancelar">Seguir viendo habitaciones</a>
        </div>

        <!-- La tabla, las cantidades, los subtotales y el total los calcula js/carrito.js con la cookie carrito_aeropuerto -->
        <div class="tabla-responsiva">
            <table class="tabla carrito">
                <thead>
                    <tr>
                        <th scope="col">Imagen</th>
                        <th scope="col">Habitación</th>
                        <th scope="col">Precio por noche</th>
                        <th scope="col" class="centrado">Cantidad</th>
                        <th scope="col">Subtotal por noche</th>
                        <th scope="col" class="centrado">Quitar</th>
                    </tr>
                </thead>
                <tbody id="tabla-carrito">
                    <!-- Se llena con JS -->
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4" class="derecha"><strong>Total por noche:</strong></td>
                        <td colspan="2"><strong>$<span id="total-noche">0.00</span></strong></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="4" class="derecha">Noches de estancia:</td>
                        <td colspan="2"><span id="dias-estancia">0</span></td>
                    </tr>
                    <tr class="total-row total-final">
                        <td colspan="4" class="derecha"><strong>Total a pagar:</strong></td>
                        <td colspan="2"><strong>$<span id="total-estancia">0.00</span> MXN</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="acciones-pagina">
            <button type="button" class="btn btn-peligro" onclick="Carrito.vaciar()">Vaciar carrito</button>
        </div>

        <form action="<?php echo escapar(urlSitio("funciones/procesar_reserva.php")); ?>" method="POST" class="form-fechas">
            <h2>Detalles de tu estancia</h2>

            <div class="fechas-flex">
                <div class="grupo-fecha">
                    <label for="checkin">Fecha de llegada:</label>
                    <input type="date" name="fecha_checkin" id="checkin" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="grupo-fecha">
                    <label for="checkout">Fecha de salida:</label>
                    <input type="date" name="fecha_checkout" id="checkout" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                </div>
            </div>

            <input type="hidden" name="datos_reserva" id="datos_reserva_input">

            <?php if ($sesion_activa): ?>
                <div class="botones-formulario">
                    <button type="submit" class="btn btn-primario btn-grande">Confirmar y pagar reservación</button>
                    <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-cancelar"
                       data-confirmar="¿Deseas cancelar la reservación? Tu carrito se conservará para más tarde.">Cancelar</a>
                </div>
            <?php else: ?>
                <div class="alerta alerta-aviso">
                    Para confirmar tu reservación, por favor <a href="<?php echo escapar(urlSitio("login.php")); ?>">inicia sesión</a>.
                </div>
            <?php endif; ?>
        </form>
<?php
include("includes/pie.php");
?>
