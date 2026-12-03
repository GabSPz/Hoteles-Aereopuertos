<?php
/*
 * Plantilla común - encabezado de todas las vistas del sistema.
 *
 * Variables que la página puede definir ANTES de incluir este archivo:
 *   $ctitulo_pagina   Título de la pestaña (se completa con el nombre del hotel).
 *   $aestilos_pagina  Hojas de estilo propias, sin extensión. Ej.: array("index").
 *   $cseccion_activa  Menú resaltado: inicio | habitaciones | reservaciones | administracion | cuenta.
 *   $cclase_main      Clase CSS opcional para el elemento <main>.
 *
 * Todos los enlaces, hojas de estilo y scripts se construyen con $GLOBALS["raiz_sitio"].
 */
include_once __DIR__ . "/../config.inc.php";
include_once __DIR__ . "/../funciones/sesiones.php";
include_once __DIR__ . "/../funciones/habitaciones.php";

asegurarSesion();

$ctitulo_pagina  = isset($ctitulo_pagina) ? (string)$ctitulo_pagina : "Inicio";
$aestilos_pagina = isset($aestilos_pagina) && is_array($aestilos_pagina) ? $aestilos_pagina : array();
$cseccion_activa = isset($cseccion_activa) ? (string)$cseccion_activa : "";
$cclase_main     = isset($cclase_main) ? (string)$cclase_main : "";

$lplantilla_sesion = isset($_SESSION["cidusuario"]);
$lplantilla_admin  = $lplantilla_sesion && ($_SESSION["ctipo_usuario"] ?? "") === "admin";
$cplantilla_nombre = (string)($_SESSION["cnombre_usuario"] ?? "");

// Devuelve la clase del menú activo
$fmenu_activo = function ($cseccion) use ($cseccion_activa) {
    return $cseccion === $cseccion_activa ? " activo" : "";
};

// El botón de carrito se resalta solo en carrito.php (sección "reservaciones")
$lplantilla_en_carrito = $cseccion_activa === "reservaciones"
    && basename((string)($_SERVER["SCRIPT_NAME"] ?? "")) === "carrito.php";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escapar($ctitulo_pagina); ?> - Hotel Terminal Aérea</title>
    <link rel="icon" href="<?php echo escapar(urlSitio("imagenes/favicon.ico")); ?>" type="image/x-icon">
    <link rel="stylesheet" href="<?php echo escapar(urlSitio("estilos/generales.css")); ?>">
    <?php foreach ($aestilos_pagina as $cestilo): ?>
    <link rel="stylesheet" href="<?php echo escapar(urlSitio("estilos/" . basename($cestilo) . ".css")); ?>">
    <?php endforeach; ?>
    <?php /* Raíz del sitio para los scripts (js/modal.js, js/carrito.js): ninguna ruta escrita a mano */ ?>
    <script>window.RAIZ_SITIO = <?php echo json_encode($GLOBALS["raiz_sitio"], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>;</script>
</head>
<body>
    <a class="saltar-contenido" href="#contenido">Saltar al contenido</a>
    <header class="encabezado">
        <div class="encabezado-contenido">
            <a class="marca" href="<?php echo escapar(urlSitio("index.php")); ?>">
                <svg class="marca-icono" viewBox="0 0 24 24" width="38" height="38" aria-hidden="true" focusable="false">
                    <path fill="currentColor" d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/>
                </svg>
                <span>
                    <span class="marca-nombre">Hotel Terminal Aérea</span>
                    <span class="marca-lema">Alojamiento ejecutivo y de tránsito junto a las terminales</span>
                </span>
            </a>
            <?php if ($lplantilla_sesion): ?>
                <span class="encabezado-usuario">
                    <?php echo escapar($cplantilla_nombre); ?>
                    <span class="insignia"><?php echo $lplantilla_admin ? "Administrador" : "Huésped"; ?></span>
                </span>
            <?php endif; ?>
        </div>
    </header>

    <nav class="barra-navegacion" aria-label="Menú principal">
        <ul class="menu">
            <li class="menu-item">
                <a class="menu-enlace<?php echo $fmenu_activo("inicio"); ?>" href="<?php echo escapar(urlSitio("index.php")); ?>">Inicio</a>
            </li>

            <li class="menu-item menu-desplegable">
                <button type="button" class="menu-enlace<?php echo $fmenu_activo("habitaciones"); ?>" aria-haspopup="true">Habitaciones <span class="flecha" aria-hidden="true">▾</span></button>
                <ul class="submenu">
                    <?php foreach (obtenerCategorias() as $ccategoria_menu): ?>
                        <li><a href="<?php echo escapar(urlSitio("index.php#" . idCategoria($ccategoria_menu))); ?>"><?php echo escapar($ccategoria_menu); ?></a></li>
                    <?php endforeach; ?>
                    <li class="submenu-separador"><a href="<?php echo escapar(urlSitio("index.php#habitaciones")); ?>">Ver todas</a></li>
                </ul>
            </li>

            <li class="menu-item menu-desplegable">
                <button type="button" class="menu-enlace<?php echo $fmenu_activo("reservaciones"); ?>" aria-haspopup="true">Reservaciones <span class="flecha" aria-hidden="true">▾</span></button>
                <ul class="submenu">
                    <li><a href="<?php echo escapar(urlSitio("resultados.php")); ?>">Buscar habitaciones</a></li>
                    <li>
                        <a href="<?php echo escapar(urlSitio("carrito.php")); ?>">
                            Ver carrito <span class="contador-carrito" data-contador-carrito aria-label="Habitaciones en el carrito">0</span>
                        </a>
                    </li>
                </ul>
            </li>

            <?php if ($lplantilla_admin): ?>
            <li class="menu-item menu-desplegable">
                <button type="button" class="menu-enlace<?php echo $fmenu_activo("administracion"); ?>" aria-haspopup="true">Administración <span class="flecha" aria-hidden="true">▾</span></button>
                <ul class="submenu">
                    <li><a href="<?php echo escapar(urlSitio("admin/gestionar_habitaciones.php")); ?>">Gestionar catálogo</a></li>
                    <li><a href="<?php echo escapar(urlSitio("admin/crear_habitacion.php")); ?>">Agregar habitación</a></li>
                </ul>
            </li>
            <?php endif; ?>

            <?php /* Acceso directo al carrito, visible para todos los roles */ ?>
            <li class="menu-item menu-carrito">
                <a class="menu-enlace<?php echo $lplantilla_en_carrito ? " activo" : ""; ?>" href="<?php echo escapar(urlSitio("carrito.php")); ?>" aria-label="Carrito de reservaciones"<?php echo $lplantilla_en_carrito ? ' aria-current="page"' : ""; ?>>
                    <svg class="icono-carrito" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
                        <g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21 7H6"/>
                            <circle cx="10" cy="20" r="1.5"/>
                            <circle cx="18" cy="20" r="1.5"/>
                        </g>
                    </svg>
                    <span class="menu-carrito-texto">Carrito</span>
                    <span class="contador-carrito" data-contador-carrito>0</span>
                </a>
            </li>

            <li class="menu-item menu-desplegable menu-derecha">
                <button type="button" class="menu-enlace<?php echo $fmenu_activo("cuenta"); ?>" aria-haspopup="true">Mi cuenta <span class="flecha" aria-hidden="true">▾</span></button>
                <ul class="submenu">
                    <?php if ($lplantilla_sesion): ?>
                        <li class="submenu-texto">Sesión iniciada como <strong><?php echo escapar($cplantilla_nombre); ?></strong></li>
                        <li><a href="<?php echo escapar(urlSitio("funciones/logout.php")); ?>" data-confirmar="¿Deseas cerrar sesión?">Cerrar sesión</a></li>
                    <?php else: ?>
                        <li class="submenu-texto">Navegas como visitante</li>
                        <li><a href="<?php echo escapar(urlSitio("login.php")); ?>">Iniciar sesión</a></li>
                    <?php endif; ?>
                </ul>
            </li>
        </ul>
    </nav>

    <main id="contenido" class="contenido<?php echo $cclase_main !== "" ? " " . escapar($cclase_main) : ""; ?>">
