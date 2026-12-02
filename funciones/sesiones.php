<?php
include_once __DIR__ . "/../config.inc.php";

// Zona horaria del hotel (XAMPP trae Europe/Berlin por defecto); afecta las fechas de reservación
date_default_timezone_set("America/Mexico_City");

function asegurarSesion() {
    // Inicia la sesión solo si todavía no está activa (evita avisos por llamadas repetidas)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function validarSesion() {
    // Bloquea el acceso a usuarios que no han iniciado sesión
    asegurarSesion();

    if (!isset($_SESSION["cidusuario"])) {
        header("Location: " . $GLOBALS["raiz_sitio"] . "login.php");
        exit();
    }
}

function validarAdmin() {
    // Bloquea el acceso a quien no sea administrador (incluye la validación de sesión)
    validarSesion();

    if (($_SESSION["ctipo_usuario"] ?? "") !== "admin") {
        header("Location: " . $GLOBALS["raiz_sitio"] . "index.php");
        exit();
    }
}

function iniciarSesion($avar) {
    // Registra al usuario autenticado en la sesión
    asegurarSesion();
    session_regenerate_id(true);

    $_SESSION["cidusuario"] = (int)$avar["id_usuario"];
    $_SESSION["cnombre_usuario"] = $avar["nombre_usuario"];
    $_SESSION["ctipo_usuario"] = $avar["tipo_usuario"];
}
?>
