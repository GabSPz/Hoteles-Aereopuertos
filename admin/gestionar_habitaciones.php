<?php
include_once("../config.inc.php");
include_once("../funciones/sesiones.php");
//Página solo accesible para administradores
validarAdmin();
include_once("../funciones/habitaciones.php");
include_once("../funciones/listar.php");

// Mensajes que envían editar_habitacion.php y funciones/eliminar.php
$amensajes = array(
    "editada"        => array("alerta-exito", "Los cambios de la habitación se guardaron correctamente."),
    "eliminada"      => array("alerta-exito", "La habitación se eliminó del catálogo."),
    "no_encontrada"  => array("alerta-error", "La habitación indicada no existe o ya fue eliminada."),
    "error_eliminar" => array("alerta-error", "No fue posible eliminar la habitación. Inténtalo más tarde.")
);
$amensaje = $amensajes[leerTexto($_GET, "mensaje")] ?? null;

$ctitulo_pagina = "Gestión de habitaciones";
$aestilos_pagina = array("admin");
$cseccion_activa = "administracion";
include("../includes/encabezado.php");
?>
        <div class="titulo-pagina">
            <h1>Panel de administración</h1>
            <a href="<?php echo escapar(urlSitio("admin/crear_habitacion.php")); ?>" class="btn btn-primario">Agregar nueva habitación</a>
        </div>

        <?php if ($amensaje !== null): ?>
            <p class="alerta <?php echo $amensaje[0]; ?>" role="<?php echo $amensaje[0] === "alerta-exito" ? "status" : "alert"; ?>"><?php echo escapar($amensaje[1]); ?></p>
        <?php endif; ?>

        <h2>Inventario de habitaciones por categoría</h2>

        <div class="tabla-responsiva">
            <table class="tabla tabla-admin">
                <thead>
                    <tr>
                        <th scope="col">C&oacute;digo</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Categor&iacute;a</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Precio</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Capacidad</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Disponibles</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Imagen</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Descripci&oacute;n</th>
                        <th class="separador" aria-hidden="true"></th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php echo listarHabitacionesAdmin(); ?>
                </tbody>
            </table>
        </div>
<?php
include("../includes/pie.php");
?>
