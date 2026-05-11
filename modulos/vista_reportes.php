<?php
/**
 * modulos/vista_reportes.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Panel de administración de reportes para Moderadores
 *            y Administradores. (RF 4.1)
 *
 * Desde acá el moderador puede:
 *   - Ignorar un reporte (el archivo queda en el foro)
 *   - Eliminar el archivo reportado del foro
 *
 * VARIABLES QUE NECESITA:
 *   - $lista_de_reportes  (array)  Reportes con estado 'Pendiente'
 * ------------------------------------------------------------------
 */
?>

<!-- Título del panel -->
<h1 class="titulo">Panel de Reportes Pendientes (RF 4.1)</h1>

<?php if (empty($lista_de_reportes)): ?>

    <!-- Si no hay reportes pendientes, todo está bien -->
    <div class="tarjeta">
        <p>✅ No hay reportes pendientes en este momento. El foro está en orden.</p>
    </div>

<?php else: ?>

    <!-- Mostramos un bloque por cada reporte pendiente -->
    <?php foreach ($lista_de_reportes as $reporte): ?>

        <!-- Tarjeta de reporte con borde rojo a la izquierda para destacarlo -->
        <div class="tarjeta" style="border-left: 4px solid #EF4444;">

            <!-- Número de reporte -->
            <strong style="color:#EF4444;">🚩 Reporte #<?= $reporte['id_reporte'] ?></strong>

            <!-- Información del reporte -->
            <p style="margin:8px 0;">
                <strong>Archivo reportado:</strong>
                <?= htmlspecialchars($reporte['titulo_del_archivo']) ?>
            </p>
            <p>
                <strong>Reportado por:</strong>
                <?= htmlspecialchars($reporte['nombre_denunciante']) ?>
            </p>
            <p>
                <strong>Motivo del reporte:</strong>
                <?= htmlspecialchars($reporte['Motivo']) ?>
            </p>
            <p style="color:#aaa; font-size:12px;">
                <!-- Fecha y hora del reporte -->
                <?= date('d/m/Y H:i', strtotime($reporte['Fecha'])) ?>
            </p>

            <!-- Botones de acción del moderador -->
            <div style="display:flex; gap:10px; margin-top:15px; flex-wrap:wrap;">

                <!-- OPCIÓN 1: Ignorar el reporte (el archivo queda en el foro) -->
                <form method="POST">
                    <input type="hidden" name="accion" value="resolver_reporte">
                    <input type="hidden" name="reporte_id" value="<?= $reporte['id_reporte'] ?>">
                    <input type="hidden" name="accion_rep" value="ignorar">
                    <button type="submit" class="btn btn-secundario btn-sm">
                        ✓ Ignorar reporte
                    </button>
                </form>

                <!-- OPCIÓN 2: Borrar el archivo del foro + marcar reporte como resuelto -->
                <form method="POST"
                      onsubmit="return confirm('¿Seguro que querés eliminar el archivo del foro? Esto no se puede deshacer.')">
                    <input type="hidden" name="accion" value="resolver_reporte">
                    <input type="hidden" name="reporte_id" value="<?= $reporte['id_reporte'] ?>">
                    <input type="hidden" name="accion_rep" value="borrar">
                    <button type="submit" class="btn btn-peligro btn-sm">
                        🚫 Eliminar archivo
                    </button>
                </form>

                <!-- Ver el archivo antes de decidir -->
                <a href="ver_archivo.php?id=<?= $reporte['archivos_id_archivo'] ?>"
                   class="btn btn-primario btn-sm">
                    👁 Ver archivo
                </a>

            </div>
        </div>

    <?php endforeach; ?>

<?php endif; ?>
