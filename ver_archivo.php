<?php
/**
 * ver_archivo.php - Visualización y descarga de archivos
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra la información de un archivo específico y permite
 *            al usuario descargarlo. También registra la descarga en
 *            la tabla `descarga` si el usuario está logueado.
 *
 * PARÁMETROS GET:
 *   ?id=<id_archivo>           → Muestra la página del archivo
 *   ?id=<id_archivo>&descargar=1 → Descarga directamente el archivo
 *
 * TABLAS USADAS: archivos, materia, usuario, descarga, valoración
 * ------------------------------------------------------------------
 */

session_start();
require_once 'conexion.php';

$conexion = conectar_base_de_datos();

// Leemos el ID del archivo desde la URL
$id_archivo = (int) ($_GET['id'] ?? 0);

if (!$id_archivo) {
    die('<p style="font-family:sans-serif;padding:30px;color:red;">ID de archivo inválido.</p>');
}

// ==================================================================
// PASO 1: OBTENER DATOS DEL ARCHIVO (con JOIN a materia y usuario)
// ==================================================================
$consulta = $conexion->prepare("
    SELECT
        archivos.*,
        materia.`Nombre_materia`,
        CONCAT(usuario.`nombre`, ' ', usuario.`apellido`) AS nombre_autor
    FROM `archivos` AS archivos
    INNER JOIN `materia`  AS materia  ON archivos.`materia_id_materia`  = materia.`id_materia`
    INNER JOIN `usuario`  AS usuario  ON archivos.`usuarios_id_usuario` = usuario.`ID_usuario`
    WHERE archivos.`id_archivo` = ?
");
$consulta->execute([$id_archivo]);
$archivo = $consulta->fetch();

// Si no se encontró el archivo en la BD
if (!$archivo) {
    die('
    <div style="font-family:Segoe UI,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f3f4f6;">
        <div style="text-align:center;padding:40px;">
            <div style="font-size:60px;">📭</div>
            <h2 style="color:#1f2937;margin:16px 0 8px;">Archivo no encontrado</h2>
            <p style="color:#6b7280;">El archivo que buscás no existe o fue eliminado del foro.</p>
            <a href="faita.php?vista=explorar"
               style="display:inline-block;margin-top:20px;padding:10px 22px;background:#3b82f6;color:#fff;border-radius:8px;text-decoration:none;font-weight:600;">
               ← Volver al foro
            </a>
        </div>
    </div>
    ');
}

// Estado del usuario
$usuario_logueado = isset($_SESSION['usuario_id']);
$id_usuario = $usuario_logueado ? $_SESSION['usuario_id'] : null;

// Ruta física del archivo en el servidor
$ruta_fisica = __DIR__ . '/subidas/' . $archivo['Url_Store'];
$archivo_existe = file_exists($ruta_fisica);

// ==================================================================
// PASO 2: SI PIDEN DESCARGA DIRECTA (?descargar=1)
// ==================================================================
if (isset($_GET['descargar']) && $archivo_existe) {

    // Registramos la descarga en la BD si el usuario está logueado
    if ($usuario_logueado) {
        // Evitamos duplicar si ya descargó hoy
        $check = $conexion->prepare(
            "SELECT id_descarga FROM `descarga`
             WHERE `usuarios_id_usuario` = ? AND `id_archivo` = ?
             LIMIT 1"
        );
        $check->execute([$id_usuario, $id_archivo]);

        if (!$check->fetch()) {
            $insertar = $conexion->prepare(
                "INSERT INTO `descarga` (`usuarios_id_usuario`, `id_archivo`, `fecha_descarga`)
                 VALUES (?, ?, NOW())"
            );
            $insertar->execute([$id_usuario, $id_archivo]);
        }
    }

    // Enviamos el archivo al navegador para descarga
    $nombre_descarga = $archivo['titulo'] . '.' . $archivo['formato'];
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $nombre_descarga . '"');
    header('Content-Length: ' . filesize($ruta_fisica));
    header('Cache-Control: no-cache');
    readfile($ruta_fisica);
    exit;
}

// ==================================================================
// MODO VISTA PREVIA (?preview=1)
// Sirve el archivo al navegador SIN forzar la descarga
// ==================================================================
if (isset($_GET['preview']) && $archivo_existe) {

    // Tabla que relaciona extensiones con tipos MIME
    $tipos_mime = array(
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'svg' => 'image/svg+xml',
        'txt' => 'text/plain; charset=utf-8',
    );

    $extension = strtolower($archivo['formato']);

    if (isset($tipos_mime[$extension])) {
        $mime = $tipos_mime[$extension];
    } else {
        $mime = 'application/octet-stream';
    }

    // 'inline' le dice al navegador que muestre el archivo (no que lo descargue)
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . $archivo['Url_Store'] . '"');
    header('Content-Length: ' . filesize($ruta_fisica));
    readfile($ruta_fisica);
    exit;
}

// ==================================================================
// PASO 3: OBTENER VALORACIÓN PROMEDIO DEL ARCHIVO
// ==================================================================
$q_prom = $conexion->prepare(
    "SELECT AVG(CAST(`puntaje` AS UNSIGNED)) AS promedio, COUNT(*) AS total
     FROM `valoración`
     WHERE `archivos_id_archivo` = ?"
);
$q_prom->execute([$id_archivo]);
$val = $q_prom->fetch();
$promedio = $val['promedio'] ? round($val['promedio'], 1) : null;
$total_val = $val['total'];

// Verificar si el usuario ya valoró este archivo
$ya_valoro = false;
if ($usuario_logueado) {
    $q_check = $conexion->prepare(
        "SELECT id_valoracion FROM `valoración`
         WHERE `archivos_id_archivo` = ? AND `usuarios_id_usuario` = ?"
    );
    $q_check->execute([$id_archivo, $id_usuario]);
    $ya_valoro = (bool) $q_check->fetch();
}

// ==================================================================
// PASO 4: PROCESAR VALORACIÓN O REPORTE (POST)
// ==================================================================
$mensaje = '';
$tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $usuario_logueado) {

    $accion_post = $_POST['accion_vista'] ?? '';

    // --- Registrar valoración ---
    if ($accion_post === 'valorar' && !$ya_valoro) {
        $puntuacion = (int) ($_POST['puntuacion'] ?? 0);
        if ($puntuacion >= 1 && $puntuacion <= 5) {
            $ins = $conexion->prepare(
                "INSERT INTO `valoración` (`archivos_id_archivo`, `usuarios_id_usuario`, `puntuacion`)
                 VALUES (?, ?, ?)"
            );
            $ins->execute([$id_archivo, $id_usuario, $puntuacion]);
            $mensaje = '¡Gracias por tu valoración!';
            $tipo_msg = 'exito';
            $ya_valoro = true;
        }
    }

    // --- Registrar reporte ---
    if ($accion_post === 'reportar') {
        $motivo = trim($_POST['motivo'] ?? '');
        if ($motivo) {
            // Verificamos que no haya reportado ya este archivo
            $check_rep = $conexion->prepare(
                "SELECT id_reporte FROM `reporte`
                 WHERE `archivos_id_archivo` = ? AND `usuarios_id_usuario` = ?"
            );
            $check_rep->execute([$id_archivo, $id_usuario]);
            if ($check_rep->fetch()) {
                $mensaje = 'Ya reportaste este archivo anteriormente.';
                $tipo_msg = 'aviso';
            } else {
                $ins_rep = $conexion->prepare(
                    "INSERT INTO `reporte` (`archivos_id_archivo`, `usuarios_id_usuario`, `Motivo`, `Estado`, `Fecha`)
                     VALUES (?, ?, ?, 'Pendiente', NOW())"
                );
                $ins_rep->execute([$id_archivo, $id_usuario, $motivo]);
                $mensaje = 'Reporte enviado. Un moderador lo revisará.';
                $tipo_msg = 'exito';
            }
        }
    }
}

// Formatear tamaño
function formatear_bytes($bytes)
{
    if ($bytes >= 1073741824)
        return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)
        return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)
        return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAITA — <?= htmlspecialchars($archivo['titulo']) ?></title>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #F9FAFB;
            color: #1F2937;
            min-height: 100vh;
        }

        /* Barra superior */
        .topbar {
            background: #fff;
            border-bottom: 1px solid #E5E7EB;
            padding: 0 32px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .topbar-logo {
            font-size: 20px;
            font-weight: 800;
            color: #3B82F6;
            letter-spacing: 4px;
        }

        .topbar a {
            color: #6B7280;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        .topbar a:hover {
            color: #3B82F6;
        }

        /* Contenido principal */
        .contenido {
            max-width: 860px;
            margin: 40px auto;
            padding: 0 24px;
        }

        /* Tarjeta principal del archivo */
        .tarjeta-archivo {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #E5E7EB;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .archivo-header {
            background: linear-gradient(135deg, #3B82F6, #6366F1);
            color: #fff;
            padding: 32px 36px;
        }

        .badge-formato {
            display: inline-block;
            background: rgba(255, 255, 255, 0.25);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .archivo-titulo {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .archivo-meta {
            font-size: 14px;
            opacity: 0.85;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .archivo-body {
            padding: 28px 36px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .info-item label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #9CA3AF;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 4px;
        }

        .info-item span {
            font-size: 15px;
            font-weight: 600;
            color: #1F2937;
        }

        /* Botones */
        .acciones {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            padding-top: 20px;
            border-top: 1px solid #E5E7EB;
        }

        .btn {
            padding: 11px 22px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: transform 0.15s, box-shadow 0.15s, background 0.15s;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-primario {
            background: #3B82F6;
            color: #fff;
        }

        .btn-primario:hover {
            background: #2563EB;
        }

        .btn-secundario {
            background: #F3F4F6;
            color: #6B7280;
            border: 1px solid #E5E7EB;
        }

        .btn-peligro {
            background: #FEE2E2;
            color: #EF4444;
            border: 1px solid #FECACA;
        }

        .btn-peligro:hover {
            background: #EF4444;
            color: #fff;
        }

        /* Alertas */
        .alerta {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            border-left: 4px solid;
        }

        .alerta.exito {
            background: #ECFDF5;
            color: #065F46;
            border-color: #10B981;
        }

        .alerta.aviso {
            background: #FFFBEB;
            color: #92400E;
            border-color: #F59E0B;
        }

        .alerta.error {
            background: #FEF2F2;
            color: #991B1B;
            border-color: #EF4444;
        }

        /* Sección valoración */
        .seccion {
            background: #fff;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 24px 28px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        .seccion h3 {
            font-size: 16px;
            font-weight: 700;
            color: #1F2937;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid #E5E7EB;
        }

        .estrellas {
            display: flex;
            gap: 8px;
            margin-bottom: 14px;
        }

        .estrella-btn {
            background: none;
            border: 2px solid #D1D5DB;
            width: 42px;
            height: 42px;
            border-radius: 8px;
            font-size: 20px;
            cursor: pointer;
            transition: all 0.15s;
        }

        .estrella-btn:hover {
            border-color: #F59E0B;
            background: #FFFBEB;
            transform: scale(1.1);
        }

        .promedio-display {
            font-size: 28px;
            font-weight: 800;
            color: #D97706;
        }

        textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #E5E7EB;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            min-height: 80px;
            color: #1F2937;
        }

        textarea:focus {
            outline: none;
            border-color: #3B82F6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        .aviso-login {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 8px;
            padding: 14px 18px;
            font-size: 14px;
            color: #1E40AF;
        }

        .aviso-login a {
            color: #2563EB;
            font-weight: 700;
        }

        /* Vista previa del archivo */
        .preview-caja {
            width: 100%;
            height: 600px;
            border: none;
            border-radius: 8px;
            background: #F3F4F6;
        }

        .preview-imagen {
            max-width: 100%;
            border-radius: 8px;
            display: block;
            margin: 0 auto;
        }

        .preview-no-disponible {
            background: #F9FAFB;
            border: 2px dashed #E5E7EB;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            color: #9CA3AF;
            font-size: 15px;
        }
    </style>
</head>

<body>

    <!-- Barra superior -->
    <div class="topbar">
        <span class="topbar-logo">FAITA</span>
        <a href="faita.php?vista=explorar">← Volver al foro</a>
    </div>

    <div class="contenido">

        <?php if ($mensaje): ?>
            <div class="alerta <?= $tipo_msg ?>">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Tarjeta principal del archivo -->
        <div class="tarjeta-archivo">
            <div class="archivo-header">
                <div class="badge-formato"><?= strtoupper(htmlspecialchars($archivo['formato'])) ?></div>
                <div class="archivo-titulo"><?= htmlspecialchars($archivo['titulo']) ?></div>
                <div class="archivo-meta">
                    <span>📚 <?= htmlspecialchars($archivo['Nombre_materia']) ?></span>
                    <span>👤 <?= htmlspecialchars($archivo['nombre_autor']) ?></span>
                    <?php if ($promedio): ?>
                        <span>⭐ <?= $promedio ?>/5 (<?= $total_val ?> valoraciones)</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="archivo-body">
                <div class="info-grid">
                    <div class="info-item">
                        <label>Tipo de recurso</label>
                        <span><?= htmlspecialchars($archivo['tipo_rec'] ?: '—') ?></span>
                    </div>
                    <div class="info-item">
                        <label>Formato</label>
                        <span><?= strtoupper(htmlspecialchars($archivo['formato'])) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Tamaño</label>
                        <span><?= formatear_bytes($archivo['tamaño_bytes']) ?></span>
                    </div>
                    <div class="info-item">
                        <label>Fecha de subida</label>
                        <span><?= date('d/m/Y', strtotime($archivo['fecha_subida'])) ?></span>
                    </div>
                </div>

                <div class="acciones">
                    <?php if ($archivo_existe): ?>
                        <a href="ver_archivo.php?id=<?= $id_archivo ?>&descargar=1" class="btn btn-primario">
                            ⬇️ Descargar archivo
                        </a>
                    <?php else: ?>
                        <span style="color:#EF4444; font-size:14px; font-weight:600;">
                            ⚠️ El archivo físico no está disponible en el servidor.
                        </span>
                    <?php endif; ?>

                    <a href="faita.php?vista=explorar" class="btn btn-secundario">
                        🔍 Ver más archivos
                    </a>
                </div>
            </div>
        </div>


        <!-- Vista previa del archivo -->
        <div class="seccion">
            <h3>👁️ Vista previa</h3>

            <?php
            // Extensiones que el navegador puede mostrar directamente
            $formatos_imagen = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg');
            $formato_actual = strtolower($archivo['formato']);
            $url_preview = 'ver_archivo.php?id=' . $id_archivo . '&preview=1';
            ?>

            <?php if (!$archivo_existe): ?>
                <div class="preview-no-disponible">
                    El archivo no está disponible en el servidor.
                </div>

            <?php elseif ($formato_actual == 'pdf'): ?>
                <!-- PDF: se muestra embebido con un iframe -->
                <iframe src="<?= $url_preview ?>" class="preview-caja" title="Vista previa PDF"></iframe>

            <?php elseif (in_array($formato_actual, $formatos_imagen)): ?>
                <!-- Imagen: se muestra con una etiqueta img -->
                <img src="<?= $url_preview ?>" class="preview-imagen" alt="Vista previa">

            <?php else: ?>
                <!-- Otros formatos: sin vista previa -->
                <div class="preview-no-disponible">
                    📄 Sin vista previa para archivos <strong><?= strtoupper($formato_actual) ?></strong>.<br>
                    <small>Descargá el archivo para abrirlo.</small>
                </div>
            <?php endif; ?>
        </div>


        <!-- Sección: Valorar -->
        <div class="seccion">
            <h3>⭐ Valorar este archivo</h3>

            <?php if (!$usuario_logueado): ?>
                <div class="aviso-login">
                    <a href="login.php">Iniciá sesión</a> para poder valorar este archivo.
                </div>

            <?php elseif ($ya_valoro): ?>
                <p style="color:#6B7280; font-size:14px;">Ya valoraste este archivo. ¡Gracias por tu opinión!</p>
                <?php if ($promedio): ?>
                    <div style="margin-top:12px;">
                        <div class="promedio-display">⭐ <?= $promedio ?> / 5</div>
                        <div style="color:#9CA3AF; font-size:13px; margin-top:4px;">Basado en <?= $total_val ?> valoración(es)
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="accion_vista" value="valorar">
                    <p style="font-size:14px; color:#6B7280; margin-bottom:12px;">Seleccioná una puntuación del 1 al 5:</p>
                    <div class="estrellas">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <button type="submit" name="puntaje" value="<?= $i ?>" class="estrella-btn"
                                title="<?= $i ?> estrella(s)">
                                <?= $i ?>⭐
                            </button>
                        <?php endfor; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>


        <!-- Sección: Reportar -->
        <?php if ($usuario_logueado): ?>
            <div class="seccion">
                <h3>⚠️ Reportar este archivo</h3>
                <form method="POST">
                    <input type="hidden" name="accion_vista" value="reportar">
                    <textarea name="motivo"
                        placeholder="Describí brevemente el motivo del reporte (contenido inapropiado, archivo dañado, etc.)"
                        required></textarea>
                    <br><br>
                    <button type="submit" class="btn btn-peligro">
                        📣 Enviar reporte
                    </button>
                </form>
            </div>
        <?php endif; ?>

    </div><!-- /contenido -->

</body>

</html>