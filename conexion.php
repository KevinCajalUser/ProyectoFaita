<?php
/**
 * conexion.php - Conexión a la base de datos
 * ------------------------------------------------------------------
 * PROPÓSITO: Proveer una única función para conectarse a MySQL usando PDO.
 *
 * PDO (PHP Data Objects) es la forma moderna y segura de conectarse
 * a bases de datos en PHP. Permite usar consultas preparadas, que
 * protegen contra ataques de inyección SQL.
 *
 * USO: Incluir este archivo con require_once y luego llamar a
 *      conectar_base_de_datos() para obtener la conexión.
 * ------------------------------------------------------------------
 */

/**
 * Crea y devuelve una conexión PDO a la base de datos MySQL.
 *
 * @return PDO  Objeto de conexión listo para usar.
 */
function conectar_base_de_datos()
{
    // --- Parámetros de conexión ---
    $servidor  = 'localhost';   // El servidor MySQL (local en XAMPP)
    $nombre_bd = 'faita_db';    // Nombre de la base de datos
    $usuario   = 'root';        // Usuario por defecto de XAMPP
    $password  = '';            // Contraseña vacía por defecto en XAMPP

    // DSN = Data Source Name: indica a PDO qué motor usar y cómo conectarse
    $dsn = "mysql:host=$servidor;dbname=$nombre_bd;charset=utf8mb4";

    // Opciones de PDO para un comportamiento más seguro y cómodo
    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lanza excepciones en errores
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Devuelve filas como arrays asociativos
        PDO::ATTR_EMULATE_PREPARES   => false,                   // Usa consultas preparadas reales
    ];

    try {
        // Intentamos crear la conexión
        $conexion = new PDO($dsn, $usuario, $password, $opciones);
        return $conexion;

    } catch (PDOException $e) {
        // Si falla la conexión, mostramos un error amigable y detenemos la ejecución
        // En producción, nunca mostrar el mensaje real del error al usuario
        die('<p style="font-family:sans-serif; color:red; padding:20px;">
             ❌ <strong>Error de conexión a la base de datos.</strong><br>
             Verificá que XAMPP esté corriendo y que la base de datos "faita" exista.<br>
             <small>Detalle técnico: ' . $e->getMessage() . '</small>
        </p>');
    }
}
?>
