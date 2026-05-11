<?php
/**
 * modulos/vista_inicio.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra la pantalla de inicio del foro FAITA.
 *
 * Contenido:
 *   - Mensaje de bienvenida al usuario (o aviso de modo visitante)
 *   - Los 5 archivos subidos más recientemente (RF 5.2)
 *
 * VARIABLES QUE NECESITA:
 *   - $usuario_logueado      (bool)
 *   - $nombre_del_usuario    (string)
 *   - $archivos_recientes    (array)  Los 5 últimos archivos subidos
 * ------------------------------------------------------------------
 */
?>

<!-- Título de la sección -->
<h1 class="titulo">Bienvenido, <?= htmlspecialchars($nombre_del_usuario) ?></h1>

<?php if (!$usuario_logueado): ?>
    <!-- Aviso para visitantes: explicamos qué pueden y qué no pueden hacer -->
    <div class="alerta aviso" style="margin-bottom:20px;">
        👋 Estás navegando como <strong>visitante</strong>. Podés ver todos los archivos del foro.<br>
        Para descargar, subir o valorar necesitás
        <a href="registro.php"><strong>crear una cuenta</strong></a>
        o
        <a href="login.php"><strong>iniciar sesión</strong></a>.
        ¡Es gratis!
    </div>
<?php endif; ?>

<?php if (!empty($archivos_recientes)): ?>

    <!-- Subtítulo de la lista de aportes recientes -->
    <h2 style="font-size:16px; color:#6B7280; margin-bottom:15px;">
        Aportes Recientes (RF 5.2)
    </h2>

    <!-- Grid de tarjetas de archivos -->
    <div class="grid">

        <?php foreach ($archivos_recientes as $archivo): ?>

            <!-- Tarjeta individual de un archivo -->
            <div class="card">

                <!-- Encabezado de la tarjeta: formato del archivo -->
                <div class="card-meta">
                    <!-- Mostramos la extensión en mayúsculas: PDF, DOCX, etc. -->
                    <span class="badge-formato">
                        <?= strtoupper($archivo['formato'] ?: '?') ?>
                    </span>
                </div>

                <!-- Título del archivo -->
                <h3><?= htmlspecialchars($archivo['titulo']) ?></h3>

                <!-- Materia a la que pertenece -->
                <p>📚 <?= htmlspecialchars($archivo['Nombre_materia']) ?></p>

                <!-- Autor que lo subió -->
                <p>👤 <?= htmlspecialchars($archivo['nombre_autor']) ?></p>

                <!-- Fecha de subida formateada en formato argentino -->
                <p style="color:#aaa; font-size:12px;">
                    📅 <?= date('d/m/Y', strtotime($archivo['fecha_subida'])) ?>
                </p>

                <!-- Botones de acción de la tarjeta -->
                <div class="card-acciones">

                    <!-- Ver es PÚBLICO: cualquier visitante puede ver el detalle del archivo -->
                    <a href="ver_archivo.php?id=<?= $archivo['id_archivo'] ?>"
                       class="btn btn-primario btn-sm">
                        👁 Ver
                    </a>

                    <?php if ($usuario_logueado): ?>
                        <!-- Si está logueado, puede descargar directamente -->
                        <a href="ver_archivo.php?id=<?= $archivo['id_archivo'] ?>&descargar=1"
                           class="btn btn-secundario btn-sm">
                            ⬇ Descargar
                        </a>
                    <?php else: ?>
                        <!-- Si es visitante, el botón lo lleva al login primero -->
                        <a href="login.php"
                           class="btn btn-secundario btn-sm"
                           title="Iniciá sesión para descargar">
                            🔒 Descargar
                        </a>
                    <?php endif; ?>

                </div>
            </div>

        <?php endforeach; ?>

    </div>

<?php else: ?>

    <!-- Si no hay archivos todavía, mostramos un mensaje invitando a subir -->
    <div class="tarjeta">
        <p>No hay archivos subidos todavía. ¡Sé el primero en <a href="?vista=subir">aportar material</a>!</p>
    </div>

<?php endif; ?>
