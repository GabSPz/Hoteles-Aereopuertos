<?php
/*
================================================================================
@Sistema de Reservaciones - Hotel de Aeropuerto    Versión: 1.0
@config.inc.php
Descripción: Archivo de configuración general de los parámetros del sistema

Versión: 1.0    Creación: 25 de noviembre de 2026
Autores: Jiménez Rivera Jesús Everardo, Orduño Hara Buntarou Emiliano,
         Sánchez Peraza Gabriel
================================================================================
*/

// Parámetros necesarios para la conexión con la base de datos
$GLOBALS["servidor"] = "localhost";
$GLOBALS["usuario"] = "root";
$GLOBALS["contrasena"] = "";
$GLOBALS["base_datos"] = "aeropuerto";

// Rutas del sistema
$GLOBALS["raiz_sitio"] = "http://localhost/aeropuerto/";
$GLOBALS["directorio_raiz"] = $_SERVER['DOCUMENT_ROOT'] . "/aeropuerto/";
?>
