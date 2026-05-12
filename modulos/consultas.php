<?php
/**
 * modulos/consultas.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Centralizar TODAS las consultas de lectura (SELECT)
 *            a la base de datos en un solo lugar.
 *
 * ¿Por qué separar las consultas?
 *   - Si cambia la estructura de una tabla, sabemos exactamente
 *     dónde ir a modificar. No hay que buscar en todo el proyecto.
 *   - Cada función hace UNA sola cosa: es más fácil de entender y
 *     de corregir si algo falla.
 *
 * TODAS las funciones reciben $conexion como parámetro.
 * $conexion es el objeto PDO que devuelve conectar_base_de_datos().
 * ------------------------------------------------------------------
 */


/**
 * Obtiene la lista de todas las materias ordenadas por año y cuatrimestre.
 *
 * @param  PDO   $conexion  La conexión a la base de datos
 * @return array            Array con todas las materias
 */
function obtener_todas_las_materias($conexion)
{
    // Preparamos la consulta SQL
    $consulta = $conexion->prepare(
        "SELECT Materia.*, año_academico.descripcion AS Año_curso
         FROM `Materia`
         LEFT JOIN `año_academico` ON Materia.año_academico_id = año_academico.id_año
         ORDER BY año_academico.id_año, `cuatrimestre`, `Nombre_materia`"
    );

    // Ejecutamos (sin parámetros porque no filtramos nada)
    $consulta->execute();

    // Devolvemos todos los resultados como un array de arrays asociativos
    return $consulta->fetchAll();
}


/**
 * Obtiene TODOS los archivos del foro, junto con el nombre
 * de la materia y el nombre del autor que lo subió.
 *
 * Usamos JOIN (unión de tablas) para combinar tres tablas:
 *   - Archivos: la información del archivo
 *   - Materia: para saber a qué materia pertenece
 *   - Usuario: para saber quién lo subió
 *
 * @param  PDO   $conexion
 * @return array
 */
function obtener_todos_los_archivos($conexion)
{
    $consulta = $conexion->prepare("
        SELECT
            archivos.*,
            materia.`Nombre_materia`,
            CONCAT(usuario.`nombre`, ' ', usuario.`apellido`) AS nombre_autor
        FROM `Archivos` AS archivos
        INNER JOIN `Materia`  AS materia  ON archivos.`materia_id_materia`  = materia.`id_materia`
        INNER JOIN `Usuario`  AS usuario  ON archivos.`usuarios_id_usuario` = usuario.`ID_usuario`
        ORDER BY archivos.`fecha_subida` DESC
    ");

    $consulta->execute();
    return $consulta->fetchAll();
}


/**
 * Filtra del array de archivos solo los que pertenecen al usuario logueado.
 *
 * NOTA: No hacemos una consulta nueva a la BD aquí. Ya tenemos todos
 * los archivos en memoria (en $lista_de_archivos), entonces simplemente
 * filtramos con PHP. Esto es más eficiente que hacer otra consulta.
 *
 * @param  array $lista_de_archivos  El array completo de archivos
 * @param  int   $id_del_usuario     El ID del usuario logueado
 * @return array                     Solo los archivos de ese usuario
 */
function filtrar_archivos_del_usuario($lista_de_archivos, $id_del_usuario)
{
    $mis_archivos = [];

    foreach ($lista_de_archivos as $archivo) {
        // Si el dueño del archivo es el usuario logueado, lo incluimos
        if ($archivo['usuarios_id_usuario'] == $id_del_usuario) {
            $mis_archivos[] = $archivo;
        }
    }

    return $mis_archivos;
}


/**
 * Obtiene el historial de descargas del usuario logueado.
 * Solo se ejecuta si el usuario está logueado.
 *
 * @param  PDO $conexion
 * @param  int $id_del_usuario  El ID del usuario logueado
 * @return array
 */
function obtener_historial_de_descargas($conexion, $id_del_usuario)
{
    $consulta = $conexion->prepare("
        SELECT
            descarga.`fecha_descarga`,
            archivo.`titulo`,
            archivo.`formato`,
            archivo.`id_archivo`,
            materia.`Nombre_materia`
        FROM `Descarga` AS descarga
        INNER JOIN `Archivos` AS archivo ON descarga.`id_archivo`          = archivo.`id_archivo`
        INNER JOIN `Materia`  AS materia ON archivo.`materia_id_materia`  = materia.`id_materia`
        WHERE descarga.`usuarios_id_usuario` = ?
        ORDER BY descarga.`fecha_descarga` DESC
    ");

    // El ? es reemplazado por $id_del_usuario de forma segura (evita inyección SQL)
    $consulta->execute([$id_del_usuario]);
    return $consulta->fetchAll();
}


/**
 * Obtiene los reportes que todavía están PENDIENTES de resolver.
 * Solo se usa si el usuario es Moderador o Administrador.
 *
 * @param  PDO $conexion
 * @return array
 */
function obtener_reportes_pendientes($conexion)
{
    $consulta = $conexion->prepare("
        SELECT
            reporte.*,
            CONCAT(usuario.`nombre`, ' ', usuario.`apellido`)  AS nombre_denunciante,
            archivo.`titulo`      AS titulo_del_archivo
        FROM `Reporte` AS reporte
        INNER JOIN `Usuario`  AS usuario ON reporte.`usuarios_id_usuario` = usuario.`ID_usuario`
        INNER JOIN `Archivos` AS archivo ON reporte.`archivos_id_archivo` = archivo.`id_archivo`
        WHERE reporte.`estado_id` = 1
        ORDER BY reporte.`Fecha` DESC
    ");

    $consulta->execute();
    return $consulta->fetchAll();
}


/**
 * Obtiene todos los usuarios registrados en el sistema.
 * Solo se usa en el panel de administración.
 *
 * @param  PDO $conexion
 * @return array
 */
function obtener_todos_los_usuarios($conexion)
{
    $consulta = $conexion->prepare(
        "SELECT `ID_usuario`, `email`, `nombre`, `apellido`, rol_usuario.nombre_rol AS Rol
         FROM `Usuario`
         LEFT JOIN `rol_usuario` ON Usuario.rol_id = rol_usuario.id_rol
         ORDER BY `ID_usuario`"
    );

    $consulta->execute();
    return $consulta->fetchAll();
}
?>
