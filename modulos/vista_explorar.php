<?php
/**
 * modulos/vista_explorar.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra todos los archivos del foro con un buscador
 *            por título y filtro por materia. (RF 5.0 / 5.1)
 *
 * VARIABLES QUE NECESITA:
 *   - $usuario_logueado   (bool)
 *   - $lista_de_archivos  (array)  Todos los archivos del foro
 *   - $lista_de_materias  (array)  Todas las materias para el filtro
 * ------------------------------------------------------------------
 */

// =====================================================================
// FILTRADO DE ARCHIVOS: aplicamos el buscador y el filtro de materia
// =====================================================================

// Leemos los filtros que el usuario seleccionó en la URL
// Ejemplo de URL: faita.php?vista=explorar&q=resumen&materia=3
$texto_de_busqueda = trim($_GET['q'] ?? '');           // Texto libre para buscar en el título
$id_materia_filtro = (int) ($_GET['materia'] ?? 0);   // 0 = mostrar todas las materias

// Filtramos el array de archivos sin hacer una nueva consulta a la BD
// Recorremos todos los archivos y nos quedamos solo con los que coincidan
$archivos_filtrados = [];

foreach ($lista_de_archivos as $archivo) {
    // ¿El título contiene el texto buscado? (sin importar mayúsculas/minúsculas)
    $coincide_con_el_titulo = !$texto_de_busqueda
        || stripos($archivo['titulo'], $texto_de_busqueda) !== false;

    // ¿El archivo pertenece a la materia seleccionada?
    $coincide_con_la_materia = !$id_materia_filtro
        || $archivo['materia_id_materia'] == $id_materia_filtro;

    // Solo incluimos el archivo si AMBAS condiciones se cumplen
    if ($coincide_con_el_titulo && $coincide_con_la_materia) {
        $archivos_filtrados[] = $archivo;
    }
}
?>

<!-- Título de la sección -->
<h1 class="titulo">Explorar Archivos (RF 5.0 / 5.1)</h1>

<?php if (!$usuario_logueado): ?>
    <!-- Aviso para visitantes sobre las restricciones de descarga -->
    <div class="alerta aviso" style="margin-bottom:20px;">
        👁 Estás en modo visitante. Podés ver todos los archivos.
        <a href="login.php"><strong>Iniciá sesión</strong></a> para descargar.
    </div>
<?php endif; ?>


<!-- ============================================================ -->
<!-- FORMULARIO DE BÚSQUEDA Y FILTRO                              -->
<!-- ============================================================ -->
<div class="tarjeta">
    <!-- El formulario usa GET para que los filtros queden en la URL -->
    <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap;">

        <!-- Campo hidden para mantener la vista activa -->
        <input type="hidden" name="vista" value="explorar">

        <!-- Campo de texto libre para buscar por título -->
        <input type="text"
               name="q"
               placeholder="Buscar por título..."
               value="<?= htmlspecialchars($texto_de_busqueda) ?>"
               style="flex:2; min-width:200px;">

        <!-- Menú desplegable para filtrar por materia -->
        <select name="materia" style="flex:1; min-width:160px;">
            <option value="">Todas las materias</option>

            <?php foreach ($lista_de_materias as $materia): ?>
                <option value="<?= $materia['id_materia'] ?>"
                    <?= $id_materia_filtro == $materia['id_materia'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($materia['Nombre_materia']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <!-- Botón de búsqueda -->
        <button type="submit" class="btn btn-primario">🔍 Buscar</button>

    </form>
</div>


<!-- ============================================================ -->
<!-- RESULTADOS DE LA BÚSQUEDA                                    -->
<!-- ============================================================ -->

<?php if (empty($archivos_filtrados)): ?>
    <!-- Si no encontró nada, mostramos un mensaje amigable -->
    <div class="tarjeta">
        <p>No se encontraron archivos con ese criterio de búsqueda. Probá con otras palabras.</p>
    </div>

<?php else: ?>
    <!-- Grid de tarjetas con los resultados filtrados -->
    <div class="grid">

        <?php foreach ($archivos_filtrados as $archivo): ?>
            <div class="card">

                <div class="card-meta">
                    <!-- Formato del archivo -->
                    <span class="badge-formato">
                        <?= strtoupper($archivo['formato'] ?: '?') ?>
                    </span>

                    <!-- Promedio de valoraciones (estrellas) -->
                    <span class="badge-prom">
                        ⭐ <?= number_format($archivo['promedio'] ?? 0, 1) ?>
                    </span>
                </div>

                <!-- Título -->
                <h3><?= htmlspecialchars($archivo['titulo']) ?></h3>

                <!-- Materia -->
                <p>📚 <?= htmlspecialchars($archivo['Nombre_materia']) ?></p>

                <!-- Autor -->
                <p>👤 <?= htmlspecialchars($archivo['nombre_autor']) ?></p>

                <!-- Botones de acción -->
                <div class="card-acciones">
                    <a href="ver_archivo.php?id=<?= $archivo['id_archivo'] ?>"
                       class="btn btn-primario btn-sm">
                        👁 Ver
                    </a>

                    <?php if ($usuario_logueado): ?>
                        <a href="ver_archivo.php?id=<?= $archivo['id_archivo'] ?>&descargar=1"
                           class="btn btn-secundario btn-sm">
                            ⬇ Descargar
                        </a>
                    <?php else: ?>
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
<?php endif; ?>
