<?php
/**
 * modulos/acciones.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Procesar todas las acciones que vienen del formulario
 *            (método POST). Cada acción tiene su propia función.
 *
 * ¿Qué es una acción POST?
 *   Cuando el usuario hace clic en un botón de formulario, el
 *   navegador envía los datos al servidor. Acá los procesamos.
 *
 * FLUJO:
 *   1. El archivo faita.php incluye este módulo.
 *   2. La función procesar_accion_del_formulario() revisa qué
 *      botón se apretó y llama a la función correspondiente.
 *   3. Devuelve un mensaje de éxito o error para mostrar en pantalla.
 * ------------------------------------------------------------------
 */


/**
 * Función principal: decide qué acción ejecutar según el formulario.
 * Lee $_POST['accion'] y delega el trabajo a la función correcta.
 *
 * @param  PDO    $conexion
 * @param  bool   $usuario_logueado   ¿Hay alguien logueado?
 * @param  int    $id_del_usuario     ID del usuario logueado (o null)
 * @param  string $rol_del_usuario    Rol: Afiliado, Moderador, Administrador
 * @return array  ['texto' => string, 'tipo' => 'exito'|'error']
 */
function procesar_accion_del_formulario($conexion, $usuario_logueado, $id_del_usuario, $rol_del_usuario)
{
    // Solo procesamos si el formulario fue enviado por POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return ['texto' => '', 'tipo' => 'exito'];
    }

    // Leemos qué acción pidió el usuario (viene en un campo hidden del form)
    $accion_solicitada = $_POST['accion'] ?? '';

    // Según la acción, llamamos a la función correspondiente
    if ($accion_solicitada === 'subir') {
        return accion_subir_archivo($conexion, $usuario_logueado, $id_del_usuario);
    }

    if ($accion_solicitada === 'eliminar') {
        return accion_eliminar_archivo($conexion, $usuario_logueado, $id_del_usuario, $rol_del_usuario);
    }

    if ($accion_solicitada === 'resolver_reporte') {
        return accion_resolver_reporte($conexion, $usuario_logueado, $rol_del_usuario);
    }

    // Acciones de gestión de materias (solo para Administrador)
    if ($accion_solicitada === 'agregar_materia' && $rol_del_usuario === 'Administrador') {
        return accion_agregar_materia($conexion, $usuario_logueado);
    }

    if ($accion_solicitada === 'eliminar_materia' && $rol_del_usuario === 'Administrador') {
        return accion_eliminar_materia($conexion, $usuario_logueado);
    }

    if ($accion_solicitada === 'editar_materia' && $rol_del_usuario === 'Administrador') {
        return accion_editar_materia($conexion, $usuario_logueado);
    }

    // Si no coincide ninguna acción conocida, no hacemos nada
    return ['texto' => '', 'tipo' => 'exito'];
}


// ==================================================================
// ACCIÓN: SUBIR ARCHIVO (Requisito Funcional 2.1)
// ==================================================================

/**
 * Maneja la subida de un archivo al servidor y lo registra en la BD.
 *
 * Pasos:
 *  1. Verificamos que el usuario esté logueado.
 *  2. Validamos que el archivo no sea un script peligroso.
 *  3. Verificamos que no supere el límite de tamaño (1GB).
 *  4. Guardamos el archivo en la carpeta /subidas/ con nombre único.
 *  5. Registramos el archivo en la tabla `Archivos` de la base de datos.
 */
function accion_subir_archivo($conexion, $usuario_logueado, $id_del_usuario)
{
    // Verificación de seguridad: solo usuarios logueados pueden subir
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    // Leemos los datos que vienen del formulario
    $titulo_del_archivo = trim($_POST['titulo'] ?? '');
    $id_de_la_materia   = (int) ($_POST['materia_id'] ?? 0);
    $tipo_de_recurso    = trim($_POST['tipo_rec'] ?? '');

    // Verificamos que haya un archivo seleccionado y que los campos estén completos
    if (empty($_FILES['archivo']['name']) || !$titulo_del_archivo || !$id_de_la_materia) {
        return ['texto' => 'Completá todos los campos y seleccioná un archivo.', 'tipo' => 'error'];
    }

    // Extraemos el nombre original y la extensión del archivo
    $nombre_original_del_archivo = $_FILES['archivo']['name'];
    $extension_del_archivo       = strtolower(pathinfo($nombre_original_del_archivo, PATHINFO_EXTENSION));
    $tamanio_en_bytes            = $_FILES['archivo']['size'];

    // Lista de extensiones peligrosas que bloqueamos (scripts que podrían ejecutarse en el server)
    $extensiones_bloqueadas = ['php', 'js', 'exe', 'bat', 'sh', 'py', 'rb'];

    // Límite de tamaño: 1 Gigabyte = 1.073.741.824 bytes
    $limite_de_tamanio_en_bytes = 1073741824;

    // Validación 1: ¿La extensión está bloqueada?
    if (in_array($extension_del_archivo, $extensiones_bloqueadas)) {
        return ['texto' => 'Tipo de archivo no permitido. No se aceptan scripts ejecutables. (RF 1.2)', 'tipo' => 'error'];
    }

    // Validación 2: ¿El archivo es demasiado grande?
    if ($tamanio_en_bytes > $limite_de_tamanio_en_bytes) {
        return ['texto' => 'El archivo supera el límite de 1GB permitido. (RF 1.1)', 'tipo' => 'error'];
    }

    // Definimos la ruta de la carpeta donde vamos a guardar los archivos
    $ruta_de_la_carpeta_subidas = __DIR__ . '/../subidas/';

    // Creamos la carpeta si no existe todavía
    if (!is_dir($ruta_de_la_carpeta_subidas)) {
        mkdir($ruta_de_la_carpeta_subidas, 0755, true);
    }

    // Generamos un nombre único para el archivo para evitar sobreescrituras
    // uniqid() genera un string único basado en el tiempo actual
    $nombre_unico_del_archivo = uniqid('faita_') . '.' . $extension_del_archivo;
    $ruta_completa_de_destino = $ruta_de_la_carpeta_subidas . $nombre_unico_del_archivo;

    // Movemos el archivo desde la carpeta temporal del servidor a nuestra carpeta /subidas/
    $subida_exitosa = move_uploaded_file($_FILES['archivo']['tmp_name'], $ruta_completa_de_destino);

    if ($subida_exitosa) {
        // Ahora registramos el archivo en la base de datos
        $consulta = $conexion->prepare(
            "INSERT INTO `Archivos`
                (`titulo`, `tipo_recurso`, `Url_Store`, `formato`, `tamaño_bytes`, `materia_id_materia`, `usuarios_id_usuario`)
             VALUES
                (?, ?, ?, ?, ?, ?, ?)"
        );

        $consulta->execute([
            $titulo_del_archivo,
            $tipo_de_recurso,
            $nombre_unico_del_archivo, // Solo guardamos el nombre del archivo, no la ruta completa
            $extension_del_archivo,
            $tamanio_en_bytes,
            $id_de_la_materia,
            $id_del_usuario
        ]);

        return ['texto' => "¡Archivo <strong>$titulo_del_archivo</strong> subido correctamente al foro!", 'tipo' => 'exito'];
    } else {
        return ['texto' => 'Error al guardar el archivo en el servidor. Contactá al administrador.', 'tipo' => 'error'];
    }
}


// ==================================================================
// ACCIÓN: ELIMINAR ARCHIVO (Requisito Funcional 2.3)
// ==================================================================

/**
 * Elimina un archivo del servidor y lo borra de la base de datos.
 *
 * Solo puede eliminar:
 *  - El propio autor del archivo
 *  - Un Moderador o Administrador
 */
function accion_eliminar_archivo($conexion, $usuario_logueado, $id_del_usuario, $rol_del_usuario)
{
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    $id_del_archivo_a_eliminar = (int) ($_POST['archivo_id'] ?? 0);

    // Primero buscamos el archivo para verificar que existe y quién es el dueño
    $consulta = $conexion->prepare("SELECT * FROM `Archivos` WHERE `id_archivo` = ?");
    $consulta->execute([$id_del_archivo_a_eliminar]);
    $datos_del_archivo = $consulta->fetch();

    // Verificamos que el archivo existe en la BD
    if (!$datos_del_archivo) {
        return ['texto' => 'No se encontró el archivo que intentás eliminar.', 'tipo' => 'error'];
    }

    // Verificamos que el usuario tenga permiso para eliminar
    $es_el_duenio     = ($datos_del_archivo['usuarios_id_usuario'] == $id_del_usuario);
    $es_moderador     = in_array($rol_del_usuario, ['Moderador', 'Administrador']);
    $tiene_permiso    = $es_el_duenio || $es_moderador;

    if (!$tiene_permiso) {
        return ['texto' => 'No tenés permiso para eliminar ese archivo.', 'tipo' => 'error'];
    }

    // Borramos el archivo físico del servidor (si todavía existe)
    $ruta_fisica_del_archivo = __DIR__ . '/../subidas/' . $datos_del_archivo['Url_Store'];
    if (file_exists($ruta_fisica_del_archivo)) {
        unlink($ruta_fisica_del_archivo); // unlink() elimina un archivo del sistema de archivos
    }

    // Borramos primero los registros dependientes para evitar errores de clave externa
    // 1. Descargas relacionadas al archivo
    $conexion->prepare("DELETE FROM `descarga` WHERE `id_archivo` = ?")->execute([$id_del_archivo_a_eliminar]);
    // 2. Valoraciones relacionadas al archivo
    $conexion->prepare("DELETE FROM `valoración` WHERE `archivos_id_archivo` = ?")->execute([$id_del_archivo_a_eliminar]);
    // 3. Reportes relacionados al archivo
    $conexion->prepare("DELETE FROM `reporte` WHERE `archivos_id_archivo` = ?")->execute([$id_del_archivo_a_eliminar]);

    // Finalmente borramos el registro principal de archivos
    $consulta_borrar = $conexion->prepare("DELETE FROM `archivos` WHERE `id_archivo` = ?");
    $consulta_borrar->execute([$id_del_archivo_a_eliminar]);

    return ['texto' => 'Archivo eliminado correctamente del foro. (RF 2.3)', 'tipo' => 'exito'];
}


// ==================================================================
// ACCIÓN: RESOLVER REPORTE (Requisito Funcional 4.1 y 4.2)
// ==================================================================

/**
 * Permite a un Moderador o Administrador resolver un reporte pendiente.
 * Puede ignorarlo (el archivo queda) o borrar el archivo reportado.
 */
function accion_resolver_reporte($conexion, $usuario_logueado, $rol_del_usuario)
{
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    // Solo Moderadores y Administradores pueden resolver reportes
    if (!in_array($rol_del_usuario, ['Moderador', 'Administrador'])) {
        return ['texto' => 'No tenés permiso para realizar esta acción.', 'tipo' => 'error'];
    }

    $id_del_reporte        = (int) ($_POST['reporte_id'] ?? 0);
    $decision_del_moderador = $_POST['accion_rep'] ?? ''; // 'ignorar' o 'borrar'

    // Si la decisión es borrar el archivo, primero lo eliminamos
    if ($decision_del_moderador === 'borrar') {
        // Buscamos el ID del archivo vinculado a este reporte
        $consulta_reporte = $conexion->prepare("SELECT `archivos_id_archivo` FROM `Reporte` WHERE `id_reporte` = ?");
        $consulta_reporte->execute([$id_del_reporte]);
        $datos_del_reporte = $consulta_reporte->fetch();

        if ($datos_del_reporte) {
            $id_arch = $datos_del_reporte['archivos_id_archivo'];

            // Borramos primero los registros dependientes para evitar errores de clave externa
            $conexion->prepare("DELETE FROM `descarga`   WHERE `id_archivo`         = ?")->execute([$id_arch]);
            $conexion->prepare("DELETE FROM `valoración` WHERE `archivos_id_archivo` = ?")->execute([$id_arch]);
            $conexion->prepare("DELETE FROM `reporte`    WHERE `archivos_id_archivo` = ?")->execute([$id_arch]);

            // Ahora sí podemos eliminar el archivo sin violar claves externas
            $conexion->prepare("DELETE FROM `archivos` WHERE `id_archivo` = ?")->execute([$id_arch]);
        }

        $texto_resultado = 'Archivo reportado eliminado del foro. (RF 4.2)';
    } else {
        $texto_resultado = 'Reporte ignorado. El archivo permanece disponible en el foro.';
    }

    // Marcamos el reporte como "Resuelto" en la base de datos
    $consulta_actualizar = $conexion->prepare("UPDATE `Reporte` SET `estado_id` = 2 WHERE `id_reporte` = ?");
    $consulta_actualizar->execute([$id_del_reporte]);

    return ['texto' => $texto_resultado, 'tipo' => 'exito'];
}


// ==================================================================
// ACCIÓN: AGREGAR MATERIA (Requisito Funcional 6.1)
// ==================================================================

/**
 * Agrega una nueva materia a la base de datos.
 * Solo puede hacerlo el Administrador.
 */
function accion_agregar_materia($conexion, $usuario_logueado)
{
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    $nombre_de_la_materia   = trim($_POST['nombre_materia'] ?? '');
    $cuatrimestre           = $_POST['cuatrimestre'] ?? '1';
    $anio_de_cursada        = (int) ($_POST['anio_curso'] ?? 1);
    $codigo_de_asignatura   = trim($_POST['cod_asignatura'] ?? '');

    if (!$nombre_de_la_materia) {
        return ['texto' => 'El nombre de la materia es obligatorio.', 'tipo' => 'error'];
    }

    $consulta = $conexion->prepare(
        "INSERT INTO `Materia` (`Nombre_materia`, `cuatrimestre`, `año_academico_id`, `Cod_asignatura`)
         VALUES (?, ?, ?, ?)"
    );
    $consulta->execute([$nombre_de_la_materia, $cuatrimestre, $anio_de_cursada, $codigo_de_asignatura]);

    return ['texto' => "¡Materia <strong>$nombre_de_la_materia</strong> agregada exitosamente!", 'tipo' => 'exito'];
}


// ==================================================================
// ACCIÓN: ELIMINAR MATERIA
// ==================================================================

/**
 * Elimina una materia, pero solo si no tiene archivos asociados.
 * Esto protege la integridad de los datos (no dejamos archivos huérfanos).
 */
function accion_eliminar_materia($conexion, $usuario_logueado)
{
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    $id_de_la_materia = (int) ($_POST['materia_id'] ?? 0);

    // Verificamos si la materia tiene archivos asociados antes de borrarla
    $consulta_verificar = $conexion->prepare("SELECT COUNT(*) AS cantidad FROM `Archivos` WHERE `materia_id_materia` = ?");
    $consulta_verificar->execute([$id_de_la_materia]);
    $cantidad_de_archivos = $consulta_verificar->fetch()['cantidad'];

    if ($cantidad_de_archivos > 0) {
        return [
            'texto' => "No se puede eliminar: la materia tiene $cantidad_de_archivos archivo(s) asociado(s). Eliminá los archivos primero.",
            'tipo'  => 'error'
        ];
    }

    // Si no tiene archivos, procedemos a eliminar la materia
    $consulta_borrar = $conexion->prepare("DELETE FROM `Materia` WHERE `id_materia` = ?");
    $consulta_borrar->execute([$id_de_la_materia]);

    return ['texto' => 'Materia eliminada correctamente.', 'tipo' => 'exito'];
}


// ==================================================================
// ACCIÓN: EDITAR MATERIA
// ==================================================================

/**
 * Actualiza los datos de una materia existente en la base de datos.
 */
function accion_editar_materia($conexion, $usuario_logueado)
{
    if (!$usuario_logueado) {
        header('Location: login.php?msg=requiere_login');
        exit;
    }

    $id_de_la_materia     = (int) ($_POST['materia_id'] ?? 0);
    $nombre_de_la_materia = trim($_POST['nombre_materia'] ?? '');
    $cuatrimestre         = $_POST['cuatrimestre'] ?? '1';
    $anio_de_cursada      = (int) ($_POST['anio_curso'] ?? 1);
    $codigo_asignatura    = trim($_POST['cod_asignatura'] ?? '');

    if (!$nombre_de_la_materia) {
        return ['texto' => 'El nombre de la materia es obligatorio.', 'tipo' => 'error'];
    }

    $consulta = $conexion->prepare(
        "UPDATE `Materia`
         SET `Nombre_materia` = ?, `cuatrimestre` = ?, `año_academico_id` = ?, `Cod_asignatura` = ?
         WHERE `id_materia` = ?"
    );
    $consulta->execute([$nombre_de_la_materia, $cuatrimestre, $anio_de_cursada, $codigo_asignatura, $id_de_la_materia]);

    return ['texto' => 'Materia actualizada correctamente.', 'tipo' => 'exito'];
}
?>
