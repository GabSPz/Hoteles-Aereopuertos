<?php
include_once("../config.inc.php");
include_once("../funciones/sesiones.php");
//Página solo accesible para administradores (antes de procesar cualquier formulario)
validarAdmin();
include_once("../funciones/acceso_bd.php");
include_once("../funciones/habitaciones.php");
include_once("../funciones/crear.php");

$amensaje = agregarHabitacion();

// Si hubo un error se conservan los datos capturados para no volver a escribirlos
$lconservar = ($amensaje !== null && $amensaje["tipo"] === "error");
function valorPrevio($cclave, $lconservar) {
    return $lconservar ? escapar(leerTexto($_POST, $cclave)) : "";
}
$ccategoria_previa = $lconservar ? leerTexto($_POST, "slct_categoria") : "";
$ctitulo_pagina = "Agregar habitación";
$aestilos_pagina = array("admin");
$cseccion_activa = "administracion";
include("../includes/encabezado.php");
?>
        <div class="titulo-pagina">
            <h1>Agregar nueva habitación</h1>
            <a href="<?php echo escapar(urlSitio("admin/gestionar_habitaciones.php")); ?>" class="btn btn-cancelar">Volver al listado</a>
        </div>

        <form id="crear_form" name="frm_agregar" class="formulario-admin" action="<?php echo escapar(urlSitio("admin/crear_habitacion.php")); ?>" method="POST" enctype="multipart/form-data">
            <?php if ($amensaje !== null): ?>
                <?php $lexito = $amensaje["tipo"] === "exito"; ?>
                <p class="alerta <?php echo $lexito ? "alerta-exito" : "alerta-error"; ?>" role="<?php echo $lexito ? "status" : "alert"; ?>"><?php echo escapar($amensaje["texto"]); ?></p>
            <?php endif; ?>

            <table>
                <tr>
                    <td><label for="codigo">C&oacute;digo:</label></td>
                    <td><input type="text" id="codigo" name="txt_codigo" required placeholder="Ej.: EST03" maxlength="5" value="<?php echo valorPrevio("txt_codigo", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="categoria">Categor&iacute;a:</label></td>
                    <td>
                        <select id="categoria" name="slct_categoria" required>
                            <option value="">-- Seleccionar --</option>
                            <?php foreach (obtenerCategorias() as $ccategoria): ?>
                                <option value="<?php echo escapar($ccategoria); ?>"<?php echo $ccategoria === $ccategoria_previa ? " selected" : ""; ?>><?php echo escapar($ccategoria); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><label for="precio">Precio por noche (MXN):</label></td>
                    <td><input type="number" id="precio" name="txt_precio" step="0.01" min="1" required placeholder="0.00" value="<?php echo valorPrevio("txt_precio", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="capacidad">Capacidad (personas):</label></td>
                    <td><input type="number" id="capacidad" name="txt_capacidad" min="1" max="10" required value="<?php echo valorPrevio("txt_capacidad", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="disponibles">Habitaciones disponibles:</label></td>
                    <td><input type="number" id="disponibles" name="txt_disponibles" min="0" max="999" required value="<?php echo valorPrevio("txt_disponibles", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="superficie">Superficie (m²):</label></td>
                    <td><input type="number" id="superficie" name="txt_superficie" min="1" max="500" required value="<?php echo valorPrevio("txt_superficie", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="camas">Tipo de camas:</label></td>
                    <td><input type="text" id="camas" name="txt_camas" maxlength="100" required placeholder="Ej.: 2 camas matrimoniales" value="<?php echo valorPrevio("txt_camas", $lconservar); ?>"></td>
                </tr>
                <tr>
                    <td><label for="descripcion">Descripci&oacute;n:</label></td>
                    <td><textarea id="descripcion" name="txt_descripcion" rows="4" required placeholder="Detalles de la habitación..."><?php echo valorPrevio("txt_descripcion", $lconservar); ?></textarea></td>
                </tr>
                <tr>
                    <td><label for="imagenes">Im&aacute;genes:</label></td>
                    <td>
                        <input type="file" id="imagenes" name="fl_imagenes[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <small class="ayuda">Puedes seleccionar una o varias im&aacute;genes JPG, PNG o WEBP (m&aacute;ximo 10, de hasta 2 MB cada una). La primera ser&aacute; la imagen principal. Si no subes ninguna, se mostrar&aacute; una imagen de respaldo.</small>
                        <div id="vista_previa" class="vista-previa"></div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <div class="botones-formulario">
                            <input type="submit" class="btn btn-primario" name="btn_agregar" value="Guardar Habitación">
                            <a href="<?php echo escapar(urlSitio("admin/gestionar_habitaciones.php")); ?>" class="btn btn-cancelar"
                               data-confirmar="¿Deseas cancelar el alta? Los datos capturados se perderán.">Cancelar</a>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
<?php
include("../includes/pie.php");
?>
