<?php
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/acceso_bd.php";
include_once __DIR__ . "/sesiones.php";

$cdestino = "login.php";

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST" && ($_POST["btn_login"] ?? "") === "Iniciar Sesión") {

    $cusuario = is_string($_POST["txt_usuario"] ?? null) ? trim($_POST["txt_usuario"]) : "";
    $ccontrasena = is_string($_POST["txt_contrasena"] ?? null) ? $_POST["txt_contrasena"] : "";

    if ($cusuario === "" || $ccontrasena === "") {
        $cdestino = "login.php?error=datos";
    }
    else {
        $pconexion = null;
        try {
            $pconexion = abrirConexion();
            $adatos = extraerRegistro(
                $pconexion,
                "SELECT id_usuario, nombre_usuario, contrasena, tipo_usuario FROM usuarios WHERE nombre_usuario = ?",
                "s",
                array($cusuario)
            );

            // Las contraseñas se comparan en texto plano (requisito de la hoja de entrega)
            if (!empty($adatos)
                && $adatos["nombre_usuario"] === $cusuario
                && hash_equals((string)$adatos["contrasena"], $ccontrasena)) {
                iniciarSesion($adatos);
                $cdestino = "index.php";
            }
            else {
                $cdestino = "login.php?error=credenciales";
            }
        }
        catch (mysqli_sql_exception $e) {
            error_log("Error al iniciar sesión: " . $e->getMessage());
            $cdestino = "login.php?error=servidor";
        }
        finally {
            cerrarConexion($pconexion);
        }
    }
}

header("Location: " . $GLOBALS["raiz_sitio"] . $cdestino);
exit();
?>
