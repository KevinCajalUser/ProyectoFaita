<?php
/**
 * faita.php - Interfaz PRINCIPAL (Orquestador)
 * ------------------------------------------------------------------
 * Este archivo es el PUNTO DE ENTRADA del sistema. Su función es
 * coordinar el trabajo de todos los módulos. Acá no hay lógica
 * compleja: solo incluimos archivos y preparamos los datos.
 *
 * FLUJO DE EJECUCIÓN:
 *   1. Se inicia la sesión de PHP (para recordar quién está logueado)
 *   2. Nos conectamos a la base de datos
 *   3. Determinamos si el usuario está logueado y cuál es su rol
 *   4. Procesamos las acciones del formulario (POST)
 *   5. Cargamos los datos necesarios de la BD
 *   6. Mostramos el HTML: header, sidebar y la vista correspondiente
 *
 * ACCESO PÚBLICO:   Cualquier visitante puede explorar y ver archivos.
 * ACCESO PRIVADO:   Solo usuarios con sesión pueden subir, descargar,
 *                   valorar y reportar.
 * ------------------------------------------------------------------
 */


// =================================================================
// PASO 1: INICIAR SESIÓN
// =================================================================
// La sesión es como una "memoria" que el servidor mantiene por usuario.
// Nos permite saber quién está logueado entre una página y otra.
session_start();


// =================================================================
// PASO 2: CARGAR LOS MÓDULOS (archivos con funciones y HTML)
// =================================================================

// Cargamos la función conectar_base_de_datos()
require_once 'conexion.php';

// Cargamos todas las funciones de consulta SELECT a la BD
require_once 'modulos/consultas.php';

// Cargamos todas las funciones de acción POST (subir, eliminar, etc.)
require_once 'modulos/acciones.php';


// =================================================================
// PASO 3: CONECTAR A LA BASE DE DATOS
// =================================================================
// $conexion es el objeto PDO que usaremos para hacer consultas.
$conexion = conectar_base_de_datos();


// =================================================================
// PASO 4: DETERMINAR EL ESTADO DEL USUARIO
// =================================================================

// ¿Hay alguien logueado? Verificamos si existe la clave 'usuario_id' en la sesión.
$usuario_logueado = isset($_SESSION['usuario_id']);

// Si está logueado, tomamos sus datos de la sesión. Si no, usamos valores por defecto.
$id_del_usuario     = $usuario_logueado ? $_SESSION['usuario_id']     : null;
$nombre_del_usuario = $usuario_logueado ? $_SESSION['usuario_nombre'] : 'Visitante';
$rol_del_usuario    = $usuario_logueado ? $_SESSION['usuario_rol']    : null;


// =================================================================
// PASO 5: MANEJAR CIERRE DE SESIÓN
// =================================================================
// Si el usuario hace clic en "Cerrar sesión", destruimos la sesión
// y lo redirigimos al login.
if (isset($_GET['logout']) && $usuario_logueado) {
    session_destroy();
    header('Location: login.php');
    exit;
}


// =================================================================
// PASO 6: DETERMINAR QUÉ VISTA MOSTRAR
// =================================================================
// La vista se controla con el parámetro GET "vista" en la URL.
// Ejemplo: faita.php?vista=explorar
// Si no viene ningún parámetro, mostramos el inicio por defecto.
$vista_activa = $_GET['vista'] ?? 'inicio';


// =================================================================
// PASO 7: PROCESAR ACCIONES DEL FORMULARIO (POST)
// =================================================================
// Si el usuario envió un formulario, lo procesamos acá.
// La función devuelve un array con el texto y tipo del mensaje.
$resultado_de_la_accion = procesar_accion_del_formulario(
    $conexion,
    $usuario_logueado,
    $id_del_usuario,
    $rol_del_usuario
);

// Separamos el texto del mensaje y su tipo (exito, error, aviso)
$texto_del_mensaje = $resultado_de_la_accion['texto'];
$tipo_del_mensaje  = $resultado_de_la_accion['tipo'];


// =================================================================
// PASO 8: CARGAR DATOS DE LA BASE DE DATOS
// =================================================================
// Traemos todos los datos que las vistas necesitan para mostrarse.

// Lista completa de materias (para menús desplegables y listados)
$lista_de_materias = obtener_todas_las_materias($conexion);

// Lista completa de archivos del foro (con materia y autor)
$lista_de_archivos = obtener_todos_los_archivos($conexion);

// Los 5 archivos más recientes (para la vista de inicio)
// array_slice($array, $inicio, $cantidad) extrae una porción del array
$archivos_recientes = array_slice($lista_de_archivos, 0, 5);

// Solo los archivos del usuario logueado (para "Mis Archivos")
$mis_archivos = $usuario_logueado
    ? filtrar_archivos_del_usuario($lista_de_archivos, $id_del_usuario)
    : [];

// Historial de descargas del usuario (solo si está logueado)
$historial_de_descargas = $usuario_logueado
    ? obtener_historial_de_descargas($conexion, $id_del_usuario)
    : [];

// Reportes pendientes (solo si es Moderador o Administrador)
$es_moderador_o_admin = $usuario_logueado && in_array($rol_del_usuario, ['Moderador', 'Administrador']);
$lista_de_reportes = $es_moderador_o_admin
    ? obtener_reportes_pendientes($conexion)
    : [];

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FAITA - Foro Académico Interactivo de Trabajos y Apuntes">
    <title>FAITA - Dashboard</title>
    <style>
        /* =========================================================
         *  VARIABLES CSS GLOBALES
         *  Definimos colores, tamaños y sombras en un solo lugar.
         *  Así si queremos cambiar un color, lo hacemos acá y
         *  se actualiza en toda la aplicación automáticamente.
         * ========================================================= */
        :root {
            /* --- Colores de fondo y superficies --- */
            --color-fondo:        #F9FAFB;  /* Fondo general, casi blanco */
            --color-superficie:   #FFFFFF;  /* Superficies de tarjetas */
            --color-borde:        #E5E7EB;  /* Bordes finos y suaves */
            --color-hover-fondo:  #F3F4F6;  /* Fondo al pasar el mouse */

            /* --- Colores de texto con jerarquía --- */
            --texto-primario:    #1F2937;  /* Títulos y contenido principal */
            --texto-secundario:  #6B7280;  /* Metadatos, subtítulos */
            --texto-terciario:   #9CA3AF;  /* Marcas de tiempo, info menor */

            /* --- Colores de acción (botones, badges) --- */
            --acento-azul:        #3B82F6;  /* Azul para acciones principales */
            --acento-azul-hover:  #2563EB;  /* Azul más oscuro al hacer hover */
            --acento-verde:       #10B981;  /* Verde para acciones positivas */
            --acento-rojo:        #EF4444;  /* Rojo para eliminar / peligro */
            --acento-gris:        #6B7280;  /* Gris para acciones secundarias */
            --acento-amarillo:    #F59E0B;  /* Ámbar para advertencias */

            /* --- Sombras para dar profundidad --- */
            --sombra-xs: 0 1px 3px rgba(0, 0, 0, 0.06);
            --sombra-sm: 0 4px 12px rgba(0, 0, 0, 0.08);
            --sombra-md: 0 8px 24px rgba(0, 0, 0, 0.10);

            /* --- Dimensiones del layout --- */
            --sidebar-ancho: 256px;  /* Ancho de la barra lateral */
            --header-alto:   60px;   /* Alto del encabezado */

            /* --- Bordes redondeados --- */
            --radio-sm: 8px;
            --radio-md: 12px;
            --radio-lg: 16px;
        }

        /* =========================================================
         *  RESET BÁSICO
         *  Eliminamos los márgenes y paddings que el navegador
         *  aplica por defecto para tener un punto de partida limpio.
         * ========================================================= */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        /* =========================================================
         *  CUERPO DE LA PÁGINA
         * ========================================================= */
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: var(--color-fondo);
            color: var(--texto-primario);
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
        }

        /* =========================================================
         *  HEADER — Barra superior fija
         *  Siempre visible en la parte de arriba de la pantalla.
         * ========================================================= */
        .header {
            position: fixed;        /* Se queda fija aunque se haga scroll */
            top: 0;
            left: var(--sidebar-ancho);
            right: 0;
            height: var(--header-alto);
            background: var(--color-superficie);
            border-bottom: 1px solid var(--color-borde);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 36px;
            z-index: 100;           /* Por encima de otros elementos */
            box-shadow: var(--sombra-xs);
        }

        .header-logo {
            font-size: 20px;
            font-weight: 800;
            color: var(--acento-azul);
            letter-spacing: 4px;
        }

        .header-usuario {
            font-size: 14px;
            color: var(--texto-secundario);
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .header-usuario a {
            color: var(--acento-rojo);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .header-usuario a:hover {
            color: #B91C1C;
        }

        /* =========================================================
         *  SIDEBAR — Barra lateral de navegación
         * ========================================================= */
        .sidebar {
            width: var(--sidebar-ancho);
            background: var(--color-superficie);
            height: 100vh;
            position: fixed;
            border-right: 1px solid var(--color-borde);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .sidebar-perfil {
            padding: 20px 20px 16px;
            border-bottom: 1px solid var(--color-borde);
            margin-top: var(--header-alto);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        /* Avatar circular con la inicial del nombre del usuario */
        .avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--acento-azul), #6366F1);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 17px;
            flex-shrink: 0;
        }

        .perfil-texto strong {
            display: block;
            font-size: 14px;
            color: var(--texto-primario);
            font-weight: 600;
        }

        .perfil-texto span {
            font-size: 12px;
            color: var(--texto-secundario);
        }

        /* Badges de rol: pequeñas etiquetas de color */
        .badge {
            display: inline-block;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 3px;
            letter-spacing: 0.3px;
        }

        .badge-admin { background: #FEF3C7; color: #92400E; }  /* Dorado */
        .badge-mod   { background: #DBEAFE; color: #1E40AF; }  /* Azul */
        .badge-afil  { background: #F3F4F6; color: #4B5563; }  /* Gris */

        /* Links del menú lateral */
        .sidebar-nav ul {
            list-style: none;
            padding: 12px 0;
        }

        .sidebar-nav li a {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            color: var(--texto-secundario);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-left: 3px solid transparent;
            border-radius: 0 8px 8px 0;
            margin-right: 12px;
            transition: all 0.2s ease;
        }

        .sidebar-nav li a:hover {
            background: var(--color-hover-fondo);
            color: var(--acento-azul);
            border-left-color: var(--acento-azul);
        }

        /* Separadores de sección en el menú (ej: "ADMINISTRACIÓN") */
        .sidebar-nav .separador {
            padding: 16px 20px 6px;
            font-size: 10px;
            font-weight: 700;
            color: var(--texto-terciario);
            text-transform: uppercase;
            letter-spacing: 1.2px;
        }

        /* =========================================================
         *  ÁREA DE CONTENIDO PRINCIPAL
         * ========================================================= */
        .main {
            margin-left: var(--sidebar-ancho);  /* Dejamos espacio para el sidebar */
            margin-top: var(--header-alto);      /* Dejamos espacio para el header */
            padding: 40px 44px;
            width: 100%;
            overflow-y: auto;
        }

        /* Títulos de sección */
        .titulo {
            font-size: 24px;
            font-weight: 700;
            color: var(--texto-primario);
            padding-bottom: 14px;
            border-bottom: 2px solid var(--color-borde);
            margin-bottom: 28px;
        }

        /* Tarjeta: contenedor con borde y sombra para agrupar contenido */
        .tarjeta {
            background: var(--color-superficie);
            border-radius: var(--radio-md);
            padding: 28px 30px;
            border: 1px solid var(--color-borde);
            box-shadow: var(--sombra-xs);
            margin-bottom: 28px;
        }

        /* =========================================================
         *  ALERTAS — mensajes de resultado de acciones
         * ========================================================= */
        .alerta {
            padding: 14px 18px;
            border-radius: var(--radio-sm);
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 500;
            border-left: 4px solid;  /* Borde izquierdo de color */
        }

        .alerta.exito { background: #ECFDF5; color: #065F46; border-color: var(--acento-verde); }
        .alerta.aviso { background: #FFFBEB; color: #92400E; border-color: var(--acento-amarillo); }
        .alerta.error { background: #FEF2F2; color: #991B1B; border-color: var(--acento-rojo); }

        /* =========================================================
         *  FORMULARIOS
         * ========================================================= */
        .form-row {
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--texto-secundario);
            margin-bottom: 6px;
            letter-spacing: 0.2px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid var(--color-borde);
            border-radius: var(--radio-sm);
            font-size: 14px;
            font-family: inherit;
            color: var(--texto-primario);
            background: var(--color-superficie);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        /* Al hacer clic en un campo, lo resaltamos con un borde azul */
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: var(--acento-azul);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        textarea {
            height: 80px;
            resize: vertical;
        }

        /* =========================================================
         *  BOTONES
         * ========================================================= */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: var(--radio-sm);
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            /* Animación suave en hover y click */
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }

        /* Al pasar el mouse, el botón sube un poco */
        .btn:hover   { transform: translateY(-1px); box-shadow: var(--sombra-sm); }

        /* Al hacer clic, el botón vuelve a su posición original */
        .btn:active  { transform: translateY(0);    box-shadow: none; }

        .btn-primario   { background: var(--acento-azul);  color: #fff; }
        .btn-primario:hover { background: var(--acento-azul-hover); }

        .btn-secundario { background: #F3F4F6; color: var(--texto-secundario); border: 1px solid var(--color-borde); }
        .btn-secundario:hover { background: var(--color-hover-fondo); }

        .btn-peligro    { background: #FEE2E2; color: var(--acento-rojo); border: 1px solid #FECACA; }
        .btn-peligro:hover { background: var(--acento-rojo); color: #fff; }

        .btn-verde      { background: var(--acento-verde); color: #fff; }
        .btn-verde:hover { background: #059669; }

        .btn-sm { padding: 6px 12px; font-size: 12px; }

        /* =========================================================
         *  GRILLA DE TARJETAS DE ARCHIVOS
         *  auto-fill + minmax crea columnas responsives automáticas:
         *  en pantallas grandes hay varias columnas, en celulares una.
         * ========================================================= */
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 22px;
        }

        /* Tarjeta individual de archivo */
        .card {
            background: var(--color-superficie);
            border-radius: var(--radio-lg);
            padding: 22px 24px;
            border: 1px solid var(--color-borde);
            box-shadow: var(--sombra-xs);
            display: flex;
            flex-direction: column;
            gap: 10px;
            /* Animación al pasar el mouse: la tarjeta flota */
            transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }

        .card:hover {
            transform: translateY(-3px);  /* Sube 3px */
            box-shadow: var(--sombra-md);
            border-color: #BFDBFE;        /* Borde azul claro */
        }

        .card-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
        }

        /* Chip con el formato del archivo: PDF, DOCX, PNG, etc. */
        .badge-formato {
            background: #EFF6FF;
            color: var(--acento-azul);
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 11px;
            letter-spacing: 0.5px;
        }

        .badge-prom { color: #D97706; font-weight: 700; font-size: 12px; }

        .card h3 {
            font-size: 15px;
            font-weight: 600;
            color: var(--texto-primario);
            line-height: 1.4;
            margin: 4px 0;
        }

        .card p {
            font-size: 13px;
            color: var(--texto-secundario);
            margin: 0;
        }

        .card .meta-fecha {
            font-size: 12px;
            color: var(--texto-terciario);
        }

        /* Fila de botones en la parte inferior de la tarjeta */
        .card-acciones {
            display: flex;
            gap: 8px;
            margin-top: auto;   /* Empuja los botones hacia abajo */
            padding-top: 14px;
            flex-wrap: wrap;
            border-top: 1px solid var(--color-borde);
        }

        /* =========================================================
         *  TABLAS (historial, usuarios, reportes)
         * ========================================================= */
        table {
            width: 100%;
            border-collapse: collapse;  /* Una sola línea entre celdas */
        }

        th, td {
            text-align: left;
            padding: 12px 16px;
            border-bottom: 1px solid var(--color-borde);
            font-size: 14px;
        }

        th {
            background: var(--color-fondo);
            color: var(--texto-terciario);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        /* Al pasar el mouse por una fila, la iluminamos levemente */
        tr:hover td {
            background: var(--color-hover-fondo);
        }
    </style>
</head>

<body>

    <?php
    // =============================================================
    // INCLUIMOS LA CABECERA (header + sidebar)
    // =============================================================
    // La cabecera necesita acceso a las variables de sesión del usuario.
    // Como ya las definimos arriba, el módulo puede usarlas directamente.
    require 'modulos/cabecera.php';
    ?>

    <!-- Área de contenido principal -->
    <main class="main">

        <?php
        // Mostramos el mensaje de resultado de la última acción (si hay alguno)
        if ($texto_del_mensaje):
        ?>
            <div class="alerta <?= $tipo_del_mensaje ?>">
                <?= $texto_del_mensaje ?>
            </div>
        <?php endif; ?>


        <?php
        // =============================================================
        // ROUTER DE VISTAS: incluimos el módulo correcto según la URL
        // =============================================================
        // Dependiendo del valor de $vista_activa, mostramos un módulo diferente.

        if ($vista_activa === 'inicio') {
            // Vista de inicio: archivos recientes
            require 'modulos/vista_inicio.php';

        } elseif ($vista_activa === 'explorar') {
            // Vista pública: todos los archivos con buscador
            require 'modulos/vista_explorar.php';

        } elseif ($vista_activa === 'subir' && $usuario_logueado) {
            // Vista privada: formulario para subir un archivo
            require 'modulos/vista_subir.php';

        } elseif ($vista_activa === 'mis_archivos' && $usuario_logueado) {
            // Vista privada: archivos propios del usuario
            require 'modulos/vista_mis_archivos.php';

        } elseif ($vista_activa === 'historial' && $usuario_logueado) {
            // Vista privada: historial de descargas
            require 'modulos/vista_historial.php';

        } elseif ($vista_activa === 'reportes' && $es_moderador_o_admin) {
            // Vista de moderación: panel de reportes
            require 'modulos/vista_reportes.php';

        } elseif ($vista_activa === 'materias' && $rol_del_usuario === 'Administrador') {
            // Vista de administración: gestión de materias
            require 'modulos/vista_materias.php';

        } elseif ($vista_activa === 'usuarios' && $rol_del_usuario === 'Administrador') {
            // Vista de administración: listado de usuarios
            require 'modulos/vista_usuarios.php';

        } else {
            // Si la vista no existe o el usuario no tiene permiso
        ?>
            <h1 class="titulo">Acceso denegado</h1>
            <div class="tarjeta">
                <p>No tenés permiso para ver esta sección, o la página no existe.</p>
            </div>
        <?php } ?>

    </main>
</body>
</html>