<?php
/**
 * login.php - Inicio de sesión de FAITA
 * ------------------------------------------------------------------
 * PROPÓSITO: Permite a un usuario registrado ingresar al sistema.
 *
 * FLUJO DE EJECUCIÓN:
 *   1. Si el usuario ya está logueado, lo mandamos directo al dashboard.
 *   2. Si llegó un formulario (POST), verificamos email y contraseña:
 *       a. Buscamos el email en la tabla `Usuario`
 *       b. Comparamos la contraseña
 *       c. Si todo está bien, guardamos la sesión y redirigimos
 *   3. Si no llegó formulario, simplemente mostramos el HTML del login.
 *
 * TABLA USADA: Usuario (ID_usuario, email, nombre, apellido, password_hash, rol_id)
 * ------------------------------------------------------------------
 */

// Iniciamos la sesión para poder leer y escribir variables de sesión
session_start();

// Si el usuario ya tiene sesión activa, no tiene sentido mostrarle el login
if (isset($_SESSION['usuario_id'])) {
    header('Location: faita.php');
    exit;
}

// Cargamos la función conectar_base_de_datos()
require_once 'conexion.php';

// Variable para almacenar el mensaje de error (empieza vacía)
$mensaje_de_error = '';


// =================================================================
// PROCESAMIENTO DEL FORMULARIO (solo se ejecuta si se envió el form)
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Leemos los datos que escribió el usuario en el formulario
    // trim() elimina los espacios en blanco del principio y final
    $email_ingresado     = trim($_POST['email']    ?? '');
    $password_ingresada  = trim($_POST['password'] ?? '');

    // Verificamos que ambos campos tengan contenido
    if ($email_ingresado && $password_ingresada) {

        // Nos conectamos a la base de datos
        $conexion = conectar_base_de_datos();

        // Buscamos al usuario por su email usando una consulta preparada (segura)
        // El ? es un parámetro que se reemplaza después con execute()
        $consulta = $conexion->prepare(
            "SELECT u.*, r.nombre_rol AS Rol 
             FROM `Usuario` u 
             LEFT JOIN `rol_usuario` r ON u.rol_id = r.id_rol 
             WHERE u.`email` = ?"
        );
        $consulta->execute([$email_ingresado]);

        // fetch() devuelve la primera fila encontrada, o false si no encontró nada
        $datos_del_usuario = $consulta->fetch();

        // Verificamos dos cosas:
        //   1. Que se encontró un usuario con ese email
        //   2. Que la contraseña ingresada coincide con el hash guardado en la BD
        if ($datos_del_usuario && password_verify($password_ingresada, $datos_del_usuario['password_hash'])) {

            // ¡Credenciales correctas! Guardamos los datos en la sesión.
            // La sesión actúa como una "memoria" entre páginas.
            $_SESSION['usuario_id']     = $datos_del_usuario['ID_usuario'];
            $_SESSION['usuario_nombre'] = $datos_del_usuario['nombre'] . ' ' . $datos_del_usuario['apellido'];
            $_SESSION['usuario_rol']    = $datos_del_usuario['Rol'];

            // Redirigimos al dashboard principal
            header('Location: faita.php');
            exit;

        } else {
            // Las credenciales no coincidieron
            $mensaje_de_error = 'Email o contraseña incorrectos. Verificá los datos e intentá de nuevo.';
        }

    } else {
        // El usuario dejó algún campo vacío
        $mensaje_de_error = 'Completá todos los campos antes de continuar.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Iniciar sesión en FAITA - Foro Académico Interactivo">
    <title>FAITA - Iniciar Sesión</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0056b3, #003d80);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .caja-login {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px 40px;
            width: 100%;
            max-width: 420px;
        }

        .logo-seccion {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-seccion h1 {
            font-size: 42px;
            color: #0056b3;
            letter-spacing: 4px;
            font-weight: 900;
        }

        .logo-seccion p {
            color: #888;
            font-size: 13px;
            margin-top: 5px;
        }

        .campo-formulario {
            margin-bottom: 18px;
        }

        label {
            display: block;
            font-size: 13px;
            color: #555;
            margin-bottom: 5px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
        }

        input:focus {
            outline: none;
            border-color: #0056b3;
        }

        .boton-ingresar {
            width: 100%;
            padding: 14px;
            background: #0056b3;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .boton-ingresar:hover {
            background: #004494;
        }

        .caja-error {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .enlace-registro {
            text-align: center;
            margin-top: 18px;
            font-size: 14px;
            color: #666;
        }

        .enlace-registro a {
            color: #0056b3;
            font-weight: bold;
            text-decoration: none;
        }
    </style>
</head>
<body>

    <div class="caja-login">

        <!-- Logo y nombre del sistema -->
        <div class="logo-seccion">
            <h1>FAITA</h1>
            <p>Foro Académico Interactivo de Trabajos y Apuntes</p>
        </div>

        <!-- Mostramos el error SOLO si hay uno -->
        <?php if ($mensaje_de_error): ?>
            <div class="caja-error">
                <?= htmlspecialchars($mensaje_de_error) ?>
            </div>
        <?php endif; ?>

        <!-- Formulario de inicio de sesión -->
        <form method="POST">

            <div class="campo-formulario">
                <label>Correo electrónico</label>
                <input type="email"
                       name="email"
                       placeholder="tu@email.com"
                       required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="campo-formulario">
                <label>Contraseña</label>
                <input type="password"
                       name="password"
                       placeholder="••••••••"
                       required>
            </div>

            <button type="submit" class="boton-ingresar">
                Ingresar al Sistema
            </button>

        </form>

        <!-- Enlace para usuarios que no tienen cuenta -->
        <div class="enlace-registro">
            ¿No tenés cuenta? <a href="registro.php">Registrarse aquí</a>
        </div>

    </div>

</body>
</html>
