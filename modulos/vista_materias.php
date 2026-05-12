<?php
/**
 * modulos/vista_materias.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Panel de gestión de materias para el Administrador.
 *            Permite agregar, editar y eliminar materias. (RF 6.1)
 *
 * VARIABLES QUE NECESITA:
 *   - $lista_de_materias  (array)  Todas las materias existentes
 * ------------------------------------------------------------------
 */
?>

<!-- Título del panel -->
<h1 class="titulo">Administrar Materias (RF 6.1)</h1>


<!-- ============================================================ -->
<!-- FORMULARIO: AGREGAR NUEVA MATERIA                            -->
<!-- ============================================================ -->
<div class="tarjeta">
    <h3 style="margin-bottom:18px; color:#3B82F6;">➕ Agregar nueva materia</h3>

    <form method="POST">
        <input type="hidden" name="accion" value="agregar_materia">

        <div class="form-row">

            <div class="form-group">
                <label>Nombre de la materia *</label>
                <input type="text"
                       name="nombre_materia"
                       placeholder="Ej: Bases de Datos II"
                       required>
            </div>

            <div class="form-group">
                <label>Código de asignatura</label>
                <input type="text"
                       name="cod_asignatura"
                       placeholder="Ej: BD302">
            </div>

        </div>

        <div class="form-row">

            <div class="form-group">
                <label>Año de cursada *</label>
                <select name="anio_curso" required>
                    <!-- Generamos las opciones del 1° al 5° año con un bucle -->
                    <?php for ($numero_de_anio = 1; $numero_de_anio <= 5; $numero_de_anio++): ?>
                        <option value="<?= $numero_de_anio ?>"><?= $numero_de_anio ?>° Año</option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Cuatrimestre *</label>
                <select name="cuatrimestre" required>
                    <option value="1">1er Cuatrimestre</option>
                    <option value="2">2do Cuatrimestre</option>
                </select>
            </div>

        </div>

        <button type="submit" class="btn btn-verde">
            Guardar Materia en la Base de Datos
        </button>
    </form>
</div>


<!-- ============================================================ -->
<!-- FORMULARIO: EDITAR MATERIA EXISTENTE                         -->
<!-- Solo aparece si el admin hizo clic en "Editar" en alguna fila -->
<!-- La URL quedaría: faita.php?vista=materias&editar_id=5        -->
<!-- ============================================================ -->
<?php
// Leemos si hay un ID de materia para editar en la URL
$id_materia_a_editar = isset($_GET['editar_id']) ? (int) $_GET['editar_id'] : 0;
$datos_de_la_materia_a_editar = null;

// Si hay un ID, buscamos sus datos en el array de materias (sin nueva consulta a la BD)
if ($id_materia_a_editar) {
    foreach ($lista_de_materias as $materia) {
        if ($materia['id_materia'] == $id_materia_a_editar) {
            $datos_de_la_materia_a_editar = $materia;
            break; // Encontramos la materia, salimos del bucle
        }
    }
}
?>

<?php if ($datos_de_la_materia_a_editar): ?>
    <!-- Panel de edición con borde ámbar para distinguirlo del formulario de agregar -->
    <div class="tarjeta" style="border-left:4px solid #F59E0B;">

        <h3 style="margin-bottom:15px; color:#856404;">
            ✏️ Editando: <?= htmlspecialchars($datos_de_la_materia_a_editar['Nombre_materia']) ?>
        </h3>

        <form method="POST">
            <input type="hidden" name="accion" value="editar_materia">
            <!-- Necesitamos enviar el ID para que la BD sepa qué fila actualizar -->
            <input type="hidden" name="materia_id" value="<?= $datos_de_la_materia_a_editar['id_materia'] ?>">

            <div class="form-row">

                <div class="form-group">
                    <label>Nombre de la materia *</label>
                    <!-- value: pre-llenamos con el valor actual -->
                    <input type="text"
                           name="nombre_materia"
                           value="<?= htmlspecialchars($datos_de_la_materia_a_editar['Nombre_materia']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Código de asignatura</label>
                    <input type="text"
                           name="cod_asignatura"
                           value="<?= htmlspecialchars($datos_de_la_materia_a_editar['Cod_asignatura'] ?? '') ?>">
                </div>

            </div>

            <div class="form-row">

                <div class="form-group">
                    <label>Año de cursada</label>
                    <select name="anio_curso">
                        <?php for ($numero_de_anio = 1; $numero_de_anio <= 5; $numero_de_anio++): ?>
                            <option value="<?= $numero_de_anio ?>"
                                <?= ($datos_de_la_materia_a_editar['año_academico_id'] ?? '') == $numero_de_anio ? 'selected' : '' ?>>
                                <?= $numero_de_anio ?>° Año
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Cuatrimestre</label>
                    <select name="cuatrimestre">
                        <option value="1" <?= $datos_de_la_materia_a_editar['cuatrimestre'] == '1' ? 'selected' : '' ?>>
                            1er Cuatrimestre
                        </option>
                        <option value="2" <?= $datos_de_la_materia_a_editar['cuatrimestre'] == '2' ? 'selected' : '' ?>>
                            2do Cuatrimestre
                        </option>
                    </select>
                </div>

            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-verde">Guardar Cambios</button>
                <!-- Cancelar: vuelve a la vista de materias sin el parámetro editar_id -->
                <a href="?vista=materias" class="btn btn-secundario">Cancelar</a>
            </div>

        </form>
    </div>
<?php endif; ?>


<!-- ============================================================ -->
<!-- LISTADO DE MATERIAS AGRUPADAS POR AÑO                        -->
<!-- ============================================================ -->
<?php
// Organizamos las materias en un array indexado por año de cursada
// Así podemos mostrar separadas las materias de 1° año, 2° año, etc.
$materias_agrupadas_por_anio = [];

foreach ($lista_de_materias as $materia) {
    $anio_de_cursada = $materia['Año_curso'] ?? 'Sin año';
    // Agrupamos: $materias_agrupadas_por_anio[1][] = materia, etc.
    $materias_agrupadas_por_anio[$anio_de_cursada][] = $materia;
}

// ksort() ordena el array por las claves (los números de año) de menor a mayor
ksort($materias_agrupadas_por_anio);
?>

<?php foreach ($materias_agrupadas_por_anio as $anio_de_cursada => $materias_del_anio): ?>

    <div class="tarjeta">

        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h3 style="color:#3B82F6; font-size:17px;">
                📅 <?= $anio_de_cursada ?>
                <span style="font-size:13px; color:#6B7280; font-weight:normal;">
                    (<?= count($materias_del_anio) ?> materia/s)
                </span>
            </h3>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Materia</th>
                    <th>Cuatrimestre</th>
                    <th>Código</th>
                    <th style="text-align:right;">Acciones</th>
                </tr>
            </thead>
            <tbody>

                <?php foreach ($materias_del_anio as $materia): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($materia['Nombre_materia']) ?></strong></td>
                        <td><?= $materia['cuatrimestre'] ?>° Cuatrimestre</td>
                        <td>
                            <span style="background:#f0f4f8; padding:2px 8px; border-radius:4px; font-size:12px;">
                                <?= htmlspecialchars($materia['Cod_asignatura'] ?? '-') ?>
                            </span>
                        </td>
                        <td style="text-align:right;">

                            <!-- Botón Editar: agrega editar_id a la URL para mostrar el formulario arriba -->
                            <a href="?vista=materias&editar_id=<?= $materia['id_materia'] ?>"
                               class="btn btn-secundario btn-sm">
                                ✏️ Editar
                            </a>

                            <!-- Botón Eliminar: envía formulario POST con confirmación -->
                            <form method="POST"
                                  style="display:inline;"
                                  onsubmit="return confirm('¿Eliminar la materia <?= addslashes($materia['Nombre_materia']) ?>? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="accion" value="eliminar_materia">
                                <input type="hidden" name="materia_id" value="<?= $materia['id_materia'] ?>">
                                <button type="submit" class="btn btn-peligro btn-sm">🗑 Eliminar</button>
                            </form>

                        </td>
                    </tr>
                <?php endforeach; ?>

            </tbody>
        </table>
    </div>

<?php endforeach; ?>

<?php if (empty($lista_de_materias)): ?>
    <div class="tarjeta">
        <p>No hay materias registradas todavía. Usá el formulario de arriba para agregar la primera.</p>
    </div>
<?php endif; ?>
