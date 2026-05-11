<?php
/**
 * modulos/vista_subir.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra el formulario para que un usuario registrado
 *            pueda subir un archivo al foro. (RF 2.1)
 *
 * VARIABLES QUE NECESITA:
 *   - $lista_de_materias  (array)  Para el menú desplegable de materias
 * ------------------------------------------------------------------
 */
?>

<!-- Título de la sección -->
<h1 class="titulo">Subir Archivo (RF 2.1)</h1>

<div class="tarjeta">

    <!-- Breve explicación de las reglas de subida -->
    <p style="color:#6B7280; font-size:14px; margin-bottom:20px;">
        Compartí tu material de estudio con el foro. <br>
        <strong>Límites:</strong> Máximo 1GB por archivo. <br>
        <strong>Formatos permitidos:</strong> PDF, Word, imágenes, ZIP, etc. <br>
        <strong>No se aceptan:</strong> Scripts (.php, .js, .exe, .bat, .sh, .py, .rb)
    </p>

    <!-- ============================================================ -->
    <!-- FORMULARIO DE SUBIDA                                          -->
    <!-- enctype="multipart/form-data" es OBLIGATORIO para subir       -->
    <!-- archivos, sin eso el archivo no llega al servidor.            -->
    <!-- ============================================================ -->
    <form method="POST" enctype="multipart/form-data">

        <!-- Campo hidden: le indica a acciones.php qué hacer con este formulario -->
        <input type="hidden" name="accion" value="subir">

        <!-- Fila 1: Título del archivo y Materia -->
        <div class="form-row">

            <div class="form-group">
                <label>Título del archivo *</label>
                <input type="text"
                       name="titulo"
                       placeholder="Ej: Resumen Parcial 2 - Bases de Datos"
                       required>
            </div>

            <div class="form-group">
                <label>Materia *</label>
                <select name="materia_id" required>
                    <option value="">Seleccioná una materia</option>

                    <?php foreach ($lista_de_materias as $materia): ?>
                        <option value="<?= $materia['id_materia'] ?>">
                            <?= htmlspecialchars($materia['Nombre_materia']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

        </div>

        <!-- Fila 2: Tipo de recurso y Archivo a subir -->
        <div class="form-row">

            <div class="form-group">
                <label>Tipo de recurso</label>
                <!-- Clasificamos el material para que sea más fácil de encontrar -->
                <select name="tipo_rec">
                    <option value="apunte">Apunte</option>
                    <option value="practica">Práctica</option>
                    <option value="resumen">Resumen</option>
                    <option value="parcial">Parcial resuelto</option>
                    <option value="otro">Otro</option>
                </select>
            </div>

            <div class="form-group">
                <label>Archivo *</label>
                <!-- El input type="file" abre el explorador de archivos del usuario -->
                <input type="file" name="archivo" required>
            </div>

        </div>

        <!-- Botón de envío del formulario -->
        <button type="submit" class="btn btn-verde">
            📁 Subir Archivo al Foro
        </button>

    </form>
</div>
