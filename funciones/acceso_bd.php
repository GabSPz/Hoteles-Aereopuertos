<?php
/*
 * Capa de acceso a datos.
 *
 * Todas las consultas se ejecutan con sentencias preparadas (mysqli_prepare).
 * En PHP 8.2 mysqli lanza mysqli_sql_exception ante cualquier fallo; quien llama
 * a estas funciones debe envolverlas en try / catch (mysqli_sql_exception $e)
 * y mostrar un mensaje amigable dentro de la plantilla del sitio.
 */
include_once __DIR__ . "/../config.inc.php";

// Comportamiento explícito: cualquier error de mysqli lanza una excepción
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

//--------------------------------------------------------------
function abrirConexion() {
    // Abre la conexión con la base de datos configurada en config.inc.php
    $pconexion = mysqli_connect(
        $GLOBALS["servidor"],
        $GLOBALS["usuario"],
        $GLOBALS["contrasena"],
        $GLOBALS["base_datos"]
    );
    mysqli_set_charset($pconexion, "utf8mb4");
    return $pconexion;
}
//--------------------------------------------------------------
function cerrarConexion($pconexion) {
    // Cierra la conexión si sigue abierta
    if ($pconexion instanceof mysqli) {
        mysqli_close($pconexion);
    }
}
//--------------------------------------------------------------
function prepararSentencia($pconexion, $csql, $ctipos = "", $aparametros = array()) {
    /* Prepara y ejecuta una sentencia SQL con parámetros (marcadores ?).
       $ctipos usa la notación de mysqli_stmt_bind_param: i = entero, d = decimal, s = cadena. */
    $pstmt = mysqli_prepare($pconexion, $csql);
    if ($ctipos !== "") {
        mysqli_stmt_bind_param($pstmt, $ctipos, ...$aparametros);
    }
    mysqli_stmt_execute($pstmt);
    return $pstmt;
}
//--------------------------------------------------------------
function extraerRegistro($pconexion, $csql, $ctipos = "", $aparametros = array()) {
    // Devuelve un único registro como arreglo asociativo, o un arreglo vacío si no existe
    $pstmt = prepararSentencia($pconexion, $csql, $ctipos, $aparametros);
    $presultado = mysqli_stmt_get_result($pstmt);
    $aregistro = mysqli_fetch_assoc($presultado);
    mysqli_free_result($presultado);
    mysqli_stmt_close($pstmt);

    return $aregistro ?: array();
}
//--------------------------------------------------------------
function extraerRegistros($pconexion, $csql, $ctipos = "", $aparametros = array()) {
    // Devuelve todos los registros como un arreglo de arreglos asociativos
    $pstmt = prepararSentencia($pconexion, $csql, $ctipos, $aparametros);
    $presultado = mysqli_stmt_get_result($pstmt);
    $aregistros = mysqli_fetch_all($presultado, MYSQLI_ASSOC);
    mysqli_free_result($presultado);
    mysqli_stmt_close($pstmt);

    return $aregistros;
}
//--------------------------------------------------------------
function existeRegistro($pconexion, $csql, $ctipos = "", $aparametros = array()) {
    // Indica si la consulta devuelve por lo menos un registro
    return !empty(extraerRegistro($pconexion, $csql, $ctipos, $aparametros));
}
//--------------------------------------------------------------
function ejecutarSentencia($pconexion, $csql, $ctipos = "", $aparametros = array()) {
    // Ejecuta INSERT, UPDATE o DELETE y devuelve el número de filas afectadas
    $pstmt = prepararSentencia($pconexion, $csql, $ctipos, $aparametros);
    $nfilas = mysqli_stmt_affected_rows($pstmt);
    mysqli_stmt_close($pstmt);

    return $nfilas;
}
//--------------------------------------------------------------
function recuperarInfoHabitacion($nid_habitacion) {
    // Datos de una habitación activa; arreglo vacío si no existe o fue dada de baja
    $pconexion = abrirConexion();
    try {
        $csql = "SELECT id_habitacion, codigo, categoria, descripcion, imagen, precio, capacidad,"
              . " disponibles, superficie_m2, tipo_camas"
              . " FROM habitaciones WHERE id_habitacion = ? AND activo = 1";
        return extraerRegistro($pconexion, $csql, "i", array((int)$nid_habitacion));
    } finally {
        cerrarConexion($pconexion);
    }
}
?>
