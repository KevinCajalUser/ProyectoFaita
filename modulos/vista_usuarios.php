<?php
/**
 * modulos/vista_usuarios.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Muestra la lista de todos los usuarios registrados
 *            en el sistema. Solo visible para el Administrador. (RF 1.4)
 *
 * VARIABLES QUE NECESITA:
 *   - $conexion  (PDO)  Para hacer la consulta de usuarios
 * ------------------------------------------------------------------
 */

// Traemos todos los usuarios de la base de datos
// Esta consulta solo se hace cuando se accede a esta vista
$lista_de_todos_los_usuarios = obtener_todos_los_usuarios($conexion);
?>

<!-- Título del panel -->
<h1 class="titulo">Gestión de Usuarios (RF 1.4)</h1>

<div class="tarjeta">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre completo</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Puntaje</th>
            </tr>
        </thead>
        <tbody>

            <?php foreach ($lista_de_todos_los_usuarios as $usuario): ?>
                <tr>
                    <!-- ID del usuario en la base de datos -->
                    <td><?= $usuario['ID_usuario'] ?></td>

                    <!-- Nombre completo -->
                    <td><?= htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']) ?></td>

                    <!-- Email -->
                    <td><?= htmlspecialchars($usuario['email']) ?></td>

                    <!-- Rol con badge de color según el tipo -->
                    <td>
                        <span class="badge badge-<?= $usuario['Rol'] === 'Administrador' ? 'admin' : ($usuario['Rol'] === 'Moderador' ? 'mod' : 'afil') ?>">
                            <?= $usuario['Rol'] ?>
                        </span>
                    </td>

                    <!-- Puntaje acumulado del usuario -->
                    <td><?= $usuario['puntaje'] ?></td>
                </tr>
            <?php endforeach; ?>

        </tbody>
    </table>
</div>
