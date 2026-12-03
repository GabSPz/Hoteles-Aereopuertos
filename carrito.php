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

        <?php /* La tabla, las cantidades, los subtotales y el resumen los calcula js/carrito.js con la cookie carrito_aeropuerto */ ?>
        <div class="carrito-distribucion">
            <section class="carrito-principal" aria-label="Habitaciones en el carrito">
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
                            <?php /* Se llena con JS */ ?>
                        </tbody>
                    </table>
                </div>
                <?php /* Oculto mientras el carrito esté vacío; js/carrito.js lo muestra al haber habitaciones */ ?>
                <div class="carrito-acciones" hidden>
                    <button type="button" class="btn btn-peligro" onclick="Carrito.vaciar()">Vaciar carrito</button>
                </div>
            </section>

            <aside class="resumen-reserva" aria-labelledby="titulo-resumen">
                <form action="<?php echo escapar(urlSitio("funciones/procesar_reserva.php")); ?>" method="POST" class="form-fechas">
                    <h2 id="titulo-resumen">Resumen de tu reservación</h2>

                    <div class="grupo-fecha">
                        <label for="checkin">Fecha de llegada:</label>
                        <input type="date" name="fecha_checkin" id="checkin" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="grupo-fecha">
                        <label for="checkout">Fecha de salida:</label>
                        <input type="date" name="fecha_checkout" id="checkout" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                    </div>

                    <dl class="resumen-lista" aria-live="polite">
                        <div class="resumen-fila">
                            <dt>Noches de estancia</dt>
                            <dd id="dias-estancia">—</dd>
                        </div>
                        <div class="resumen-fila">
                            <dt>Total por noche</dt>
                            <dd id="total-noche">$0.00</dd>
                        </div>
                        <div class="resumen-fila resumen-total">
                            <dt>Total a pagar</dt>
                            <dd id="total-estancia">—</dd>
                        </div>
                    </dl>
                    <p class="resumen-nota" id="nota-fechas">Elige tus fechas de llegada y salida para calcular el total.</p>

                    <input type="hidden" name="datos_reserva" id="datos_reserva_input">

                    <?php if ($sesion_activa): ?>
                        <div class="resumen-botones">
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
            </aside>
        </div>
<?php
include("includes/pie.php");
?>
