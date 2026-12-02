<?php
include_once("config.inc.php");
include_once("funciones/sesiones.php");
// Redirigir a index.php si ya hay una sesión activa
asegurarSesion();
if (isset($_SESSION["cidusuario"])){
    header("Location: " . $GLOBALS["raiz_sitio"] . "index.php");
    exit();
}

// Mensajes de error que envía funciones/autenticar_login.php
$amensajes_error = array(
    "datos"        => "Escribe tu usuario y tu contraseña.",
    "credenciales" => "Usuario o contraseña incorrectos. Inténtalo de nuevo.",
    "servidor"     => "No fue posible conectar con el servidor. Inténtalo más tarde."
);
$ccodigo_error = is_string($_GET["error"] ?? null) ? $_GET["error"] : "";
$cmensaje_error = $amensajes_error[$ccodigo_error] ?? "";

$ctitulo_pagina = "Iniciar sesión";
$aestilos_pagina = array("login");
$cseccion_activa = "cuenta";
include("includes/encabezado.php");
?>
        <div class="login-card">
            <h1>Iniciar sesión</h1>
            <p class="login-ayuda">Ingresa con tu cuenta de huésped o de administrador para reservar.</p>
            <?php if ($cmensaje_error !== ""): ?>
                <p class="alerta alerta-error" role="alert"><?php echo escapar($cmensaje_error); ?></p>
            <?php endif; ?>
            <form id="login_form" action="<?php echo escapar(urlSitio("funciones/autenticar_login.php")); ?>" method="post">
                <div class="campo">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="txt_usuario" maxlength="50" autocomplete="username" required>
                </div>
                <div class="campo">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="txt_contrasena" autocomplete="current-password" required>
                </div>
                <div class="botones-formulario">
                    <input type="submit" class="btn btn-primario" name="btn_login" value="Iniciar Sesión">
                    <a href="<?php echo escapar(urlSitio("index.php")); ?>" class="btn btn-cancelar">Cancelar</a>
                </div>
            </form>
        </div>
<?php
include("includes/pie.php");
?>
