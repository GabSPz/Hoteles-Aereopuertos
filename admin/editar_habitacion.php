<?php
include_once("../config.inc.php");
include_once("../funciones/sesiones.php");
//Página solo accesible para administradores: se valida ANTES de procesar el formulario de edición
validarAdmin();
include_once("../funciones/acceso_bd.php");
include_once("../funciones/habitaciones.php");
include_once("../funciones/editar.php");

// Procesa el envío del formulario (si es exitoso redirige al panel de administración)
$amensaje = editarHabitacion();

$nid_habitacion = leerEntero($_GET, "id_habitacion");
if ($nid_habitacion === 0) {
    $nid_habitacion = leerEntero($_POST, "hdn_id");
}

$adatos = array();
$aimagenes = array();
$cerror_carga = "";
if ($nid_habitacion > 0) {
    try {
        $adatos = recuperarInfoHabitacion($nid_habitacion);
        if (!empty($adatos)) {
            $pconexion = abrirConexion();
            try {
                $aimagenes = consultarImagenesHabitacion($pconexion, $nid_habitacion);
            }
            finally {
                cerrarConexion($pconexion);
            }
        }
    }
    catch (mysqli_sql_exception $e) {
        error_log("Error al consultar la habitación: " . $e->getMessage());
        $cerror_carga = "No fue posible consultar la habitación. Inténtalo más tarde.";
    }
}

if (empty($adatos) && $cerror_carga === "") {
    header("Location: " . $GLOBALS["raiz_sitio"] . "admin/gestionar_habitaciones.php?mensaje=no_encontrada");
    exit();
}
$ctitulo_pagina = "Editar habitación";
$aestilos_pagina = array("admin");
$cseccion_activa = "administracion";
include("../includes/encabezado.php");
?>
        <div class="titulo-pagina">
            <h1>Editar habitación<?php echo empty($adatos) ? "" : ": " . escapar($adatos["codigo"]); ?></h1>
            <a href="<?php echo escapar(urlSitio("admin/gestionar_habitaciones.php")); ?>" class="btn btn-cancelar">Volver al listado</a>
        </div>

        <?php if ($cerror_carga !== ""): ?>
            <p class="alerta alerta-error" role="alert"><?php echo escapar($cerror_carga); ?></p>
        <?php else: ?>
        <form id="editar_form" class="formulario-admin" action="<?php echo escapar(urlSitio("admin/editar_habitacion.php?id_habitacion=" . (int)$adatos["id_habitacion"])); ?>" method="POST" enctype="multipart/form-data">
            <?php if ($amensaje !== null): ?>
                <p class="alerta alerta-error" role="alert"><?php echo escapar($amensaje["texto"]); ?></p>
            <?php endif; ?>

            <?php /* El identificador no es editable: viaja oculto solo para saber qué registro actualizar */ ?>
            <input type="hidden" name="hdn_id" value="<?php echo (int)$adatos["id_habitacion"]; ?>">

            <table>
                <tr>
                    <td><label for="id_habitacion">ID:</label></td>
                    <td><input type="text" id="id_habitacion" value="<?php echo (int)$adatos["id_habitacion"]; ?>" readonly disabled></td>
                </tr>
                <tr>
                    <td><label for="codigo">C&oacute;digo:</label></td>
                    <td>
                        <input type="text" id="codigo" value="<?php echo escapar($adatos["codigo"]); ?>" readonly>
                        <small class="ayuda">El identificador y el c&oacute;digo de la habitaci&oacute;n no se pueden modificar.</small>
                    </td>
                </tr>
                <tr>
                    <td><label for="categoria">Categor&iacute;a:</label></td>
                    <td>
                        <select id="categoria" name="slct_categoria" required>
                            <option value="">Selecciona una categor&iacute;a</option>
                            <?php foreach (obtenerCategorias() as $ccategoria): ?>
                                <option value="<?php echo escapar($ccategoria); ?>"<?php echo $ccategoria === $adatos["categoria"] ? " selected" : ""; ?>><?php echo escapar($ccategoria); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td><label for="precio">Precio por noche (MXN):</label></td>
                    <td><input type="number" id="precio" name="txt_precio" step="0.01" min="1" value="<?php echo escapar($adatos["precio"]); ?>" required></td>
                </tr>
                <tr>
                    <td><label for="capacidad">Capacidad (personas):</label></td>
                    <td><input type="number" id="capacidad" name="txt_capacidad" min="1" max="10" value="<?php echo (int)$adatos["capacidad"]; ?>" required></td>
                </tr>
                <tr>
                    <td><label for="disponibles">Habitaciones disponibles:</label></td>
                    <td><input type="number" id="disponibles" name="txt_disponibles" min="0" max="999" value="<?php echo (int)$adatos["disponibles"]; ?>" required></td>
                </tr>
                <tr>
                    <td><label for="superficie">Superficie (m²):</label></td>
                    <td><input type="number" id="superficie" name="txt_superficie" min="1" max="500" value="<?php echo (int)$adatos["superficie_m2"]; ?>" required></td>
                </tr>
                <tr>
                    <td><label for="camas">Tipo de camas:</label></td>
                    <td><input type="text" id="camas" name="txt_camas" maxlength="100" value="<?php echo escapar($adatos["tipo_camas"]); ?>" required></td>
                </tr>
                <tr>
                    <td><label for="descripcion">Descripci&oacute;n:</label></td>
                    <td><textarea id="descripcion" name="txt_descripcion" rows="4" required><?php echo escapar($adatos["descripcion"]); ?></textarea></td>
                </tr>
                <tr>
                    <td><label>Im&aacute;genes actuales:</label></td>
                    <td>
                        <?php if (!empty($aimagenes)): ?>
                            <div class="imagenes-actuales">
                                <?php foreach ($aimagenes as $aimagen): $nid_imagen = (int)$aimagen["id_imagen"]; ?>
                                    <div class="imagen-actual">
                                        <img src="<?php echo escapar(rutaImagenHabitacion($aimagen["nombre_archivo"])); ?>" width="160" alt="Imagen <?php echo $nid_imagen; ?> de la habitación"
                                             onerror="this.onerror=null;this.src='<?php echo escapar(urlSitio("imagenes/habitaciones/sin_imagen.jpg")); ?>';">
                                        <label class="opcion-imagen">
                                            <input type="radio" name="rdo_principal" value="<?php echo $nid_imagen; ?>"<?php echo (int)$aimagen["es_principal"] === 1 ? " checked" : ""; ?>>
                                            Imagen principal
                                        </label>
                                        <label class="opcion-imagen opcion-eliminar">
                                            <input type="checkbox" name="chk_eliminar[]" value="<?php echo $nid_imagen; ?>" class="chk-eliminar-imagen">
                                            Eliminar esta imagen
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <small class="ayuda">Marca las im&aacute;genes que deseas eliminar y elige cu&aacute;l ser&aacute; la principal.</small>
                        <?php else: ?>
                            <div class="imagen-unica">
                                <img src="<?php echo escapar(rutaImagenHabitacion($adatos["imagen"])); ?>" width="200" alt="Imagen actual"
                                     onerror="this.onerror=null;this.src='<?php echo escapar(urlSitio("imagenes/habitaciones/sin_imagen.jpg")); ?>';">
                            </div>
                            <small class="ayuda"><?php echo empty($adatos["imagen"]) ? "Esta habitaci&oacute;n no tiene im&aacute;genes; se muestra la imagen de respaldo." : "Imagen principal actual."; ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td><label for="imagenes">Agregar im&aacute;genes:</label></td>
                    <td>
                        <input type="file" id="imagenes" name="fl_imagenes[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <small class="ayuda">Opcional. JPG, PNG o WEBP (m&aacute;ximo 10 a la vez, de hasta 2 MB cada una). Deja el campo vac&iacute;o para conservar solo las im&aacute;genes actuales.</small>
                        <label class="opcion-imagen">
                            <input type="radio" name="rdo_principal" value="nueva">
                            Usar la primera imagen nueva como principal
                        </label>
                        <div id="vista_previa" class="vista-previa"></div>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <div class="botones-formulario">
                            <input type="submit" class="btn btn-primario" name="btn_editar" value="Guardar Cambios">
                            <a href="<?php echo escapar(urlSitio("admin/gestionar_habitaciones.php")); ?>" class="btn btn-cancelar"
                               data-confirmar="¿Deseas cancelar la edición? Los cambios no guardados se perderán.">Cancelar</a>
                        </div>
                    </td>
                </tr>
            </table>
        </form>
        <?php endif; ?>
<?php
include("../includes/pie.php");
?>
