<?php
/**
 * modulos/cabecera.php
 * ------------------------------------------------------------------
 * PROPÓSITO: Contiene el HTML del encabezado (header) y la barra
 *            lateral de navegación (sidebar) que aparecen en todas
 *            las páginas del dashboard.
 *
 * VARIABLES QUE NECESITA (deben estar definidas antes de incluir):
 *   - $usuario_logueado  (bool)   ¿Hay alguien logueado?
 *   - $nombre_del_usuario (string) Nombre del usuario o 'Visitante'
 *   - $rol_del_usuario   (string)  Rol: Afiliado, Moderador, Administrador
 *   - $lista_de_reportes (array)   Para mostrar el contador de reportes pendientes
 * ------------------------------------------------------------------
 */
?>

<!-- ============================================================ -->
<!-- HEADER: Barra superior fija con logo e información del usuario -->
<!-- ============================================================ -->
<header class="header">

    <!-- Logo del sistema -->
    <div class="header-logo">FAITA</div>

    <!-- Información del usuario o botón de ingreso -->
    <div class="header-usuario">

        <?php if ($usuario_logueado): ?>
            <!-- Si está logueado, mostramos su nombre y el botón de cerrar sesión -->
            <span>Hola, <strong><?= htmlspecialchars($nombre_del_usuario) ?></strong></span>
            <a href="?logout=1">Cerrar sesión</a>

        <?php else: ?>
            <!-- Si no está logueado, mostramos que está en modo visitante -->
            <span style="color:#999; font-size:13px;">Modo visitante</span>
            <a href="login.php" style="color:var(--acento-azul); font-weight:bold;">Iniciar sesión</a>

        <?php endif; ?>

    </div>
</header>


<!-- ============================================================ -->
<!-- SIDEBAR: Barra lateral de navegación                         -->
<!-- ============================================================ -->
<nav class="sidebar">

    <!-- Sección de perfil del usuario en la parte superior del sidebar -->
    <div class="sidebar-perfil">

        <!-- Avatar circular con la inicial del nombre del usuario -->
        <div class="avatar">
            <?= strtoupper(substr($nombre_del_usuario, 0, 1)) ?>
        </div>

        <!-- Nombre y rol del usuario -->
        <div class="perfil-texto">
            <strong><?= htmlspecialchars($nombre_del_usuario) ?></strong>

            <?php if ($usuario_logueado): ?>
                <!-- Mostramos el rol con un color de badge diferente según el rol -->
                <span>
                    <span class="badge badge-<?= $rol_del_usuario === 'Administrador' ? 'admin' : ($rol_del_usuario === 'Moderador' ? 'mod' : 'afil') ?>">
                        <?= $rol_del_usuario ?>
                    </span>
                </span>
            <?php else: ?>
                <span style="font-size:12px; color:#aaa;">Sin cuenta</span>
            <?php endif; ?>

        </div>
    </div>

    <!-- Links de navegación -->
    <div class="sidebar-nav">
        <ul>
            <!-- SECCIONES PÚBLICAS: cualquier visitante puede verlas -->
            <li><a href="?vista=inicio">🏠 Inicio</a></li>
            <li><a href="?vista=explorar">🔍 Explorar Archivos</a></li>

            <?php if ($usuario_logueado): ?>
                <!-- SECCIONES PRIVADAS: solo usuarios logueados -->
                <li><a href="?vista=subir">📁 Subir Archivo</a></li>
                <li><a href="?vista=mis_archivos">🗂 Mis Archivos</a></li>
                <li><a href="?vista=historial">📚 Historial Descargas</a></li>

            <?php else: ?>
                <!-- Si no está logueado, mostramos botones de acceso -->
                <li style="padding: 14px 22px;">
                    <a href="login.php" class="btn btn-primario"
                       style="display:block; text-align:center; text-decoration:none; padding: 9px;">
                        Iniciar Sesión
                    </a>
                </li>
                <li style="padding: 4px 22px 14px;">
                    <a href="registro.php" class="btn btn-secundario"
                       style="display:block; text-align:center; text-decoration:none; padding: 9px;">
                        Registrarse
                    </a>
                </li>

            <?php endif; ?>

            <!-- SECCIÓN MODERACIÓN: solo para Moderadores y Administradores -->
            <?php if ($usuario_logueado && in_array($rol_del_usuario, ['Moderador', 'Administrador'])): ?>
                <li class="separador">Administración</li>
                <li>
                    <a href="?vista=reportes">
                        ⚠️ Reportes (<?= count($lista_de_reportes) ?>)
                    </a>
                </li>
            <?php endif; ?>

            <!-- SECCIÓN ADMINISTRACIÓN: solo para Administradores -->
            <?php if ($usuario_logueado && $rol_del_usuario === 'Administrador'): ?>
                <li><a href="?vista=materias">🏷 Materias</a></li>
                <li><a href="?vista=usuarios">👥 Usuarios</a></li>
            <?php endif; ?>

        </ul>
    </div>
</nav>
