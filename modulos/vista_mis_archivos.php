<?php
/**
 * modulos/vista_mis_archivos.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra los archivos que subió el usuario logueado
 *            y le permite eliminarlos. (RF 2.2 / 2.3)
 *
 * VARIABLES QUE NECESITA:
 *   - $mis_archivos  (array)  Los archivos del usuario actual
 * ------------------------------------------------------------------
 */
?>

<!-- Título de la sección -->
<h1 class="titulo">Mis Archivos (RF 2.2 / 2.3)</h1>

<?php if (empty($mis_archivos)): ?>

    <!-- Si el usuario no subió nada todavía, mostramos un mensaje amigable -->
    <div class="tarjeta">
        <p>
            No subiste ningún archivo todavía.
            <a href="?vista=subir">¡Subí tu primer aporte acá!</a>
        </p>
    </div>

<?php else: ?>

    <!-- Grid con las tarjetas de los archivos del usuario -->
    <div class="grid">

        <?php foreach ($mis_archivos as $archivo): ?>

            <div class="card">

                <!-- Encabezado: formato y fecha de subida -->
                <div class="card-meta">
                    <span class="badge-formato">
                        <?= strtoupper($archivo['formato'] ?: '?') ?>
                    </span>
                    <span style="font-size:12px; color:#aaa;">
                        <?= date('d/m/Y', strtotime($archivo['fecha_subida'])) ?>
                    </span>
                </div>

                <!-- Título del archivo -->
                <h3><?= htmlspecialchars($archivo['titulo']) ?></h3>

                <!-- Materia -->
                <p>📚 <?= htmlspecialchars($archivo['Nombre_materia']) ?></p>

                <!-- Botones de acción -->
                <div class="card-acciones">

                    <!-- Botón Ver: lleva al detalle del archivo -->
                    <a href="ver_archivo.php?id=<?= $archivo['id_archivo'] ?>"
                       class="btn btn-primario btn-sm">
                        👁 Ver
                    </a>

                    <!-- Botón Eliminar: envía un formulario POST con el ID del archivo -->
                    <!-- onsubmit="return confirm(...)" muestra una ventana de confirmación -->
                    <form method="POST"
                          style="display:inline;"
                          onsubmit="return confirm('¿Estás seguro que querés eliminar este archivo? Esta acción no se puede deshacer.')">

                        <!-- Le decimos a acciones.php qué queremos hacer -->
                        <input type="hidden" name="accion" value="eliminar">

                        <!-- Le mandamos el ID del archivo que queremos borrar -->
                        <input type="hidden" name="archivo_id" value="<?= $archivo['id_archivo'] ?>">

                        <button type="submit" class="btn btn-peligro btn-sm">
                            🗑 Eliminar
                        </button>

                    </form>

                </div>
            </div>

        <?php endforeach; ?>

    </div>

<?php endif; ?>
