<?php
/**
 * registro.php - Registro de nuevos usuarios en FAITA
 * ------------------------------------------------------------------
 * PROPÓSITO: Permite que un nuevo usuario cree una cuenta en el sistema.
 *
 * FLUJO DE EJECUCIÓN:
 *   1. Si el usuario ya está logueado, lo mandamos al dashboard.
 *   2. Si llegó un formulario (POST), procesamos el registro:
 *       a. Validamos los campos obligatorios
 *       b. Verificamos que el email no esté ya registrado
 *       c. Insertamos el nuevo usuario en la tabla `Usuario`
 *       d. Iniciamos sesión automáticamente y redirigimos
 *   3. Si no llegó formulario, mostramos el formulario de registro.
 *
 * TABLA USADA: Usuario (ID_usuario, email, nombre, apellido, password_hash, rol_id)
 * ------------------------------------------------------------------
 */

session_start();

// Si ya está logueado, no tiene sentido registrarse
if (isset($_SESSION['usuario_id'])) {
    header('Location: faita.php');
    exit;
}

require_once 'conexion.php';

$mensaje_de_error = '';
$mensaje_de_exito = '';

// =================================================================
// PROCESAMIENTO DEL FORMULARIO
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nombre          = trim($_POST['nombre']   ?? '');
    $apellido        = trim($_POST['apellido'] ?? '');
    $email           = trim($_POST['email']      ?? '');
    $password        = trim($_POST['password']   ?? '');

    // Validaciones básicas
    if (!$nombre || !$apellido || !$email || !$password) {
        $mensaje_de_error = 'Completá todos los campos obligatorios.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje_de_error = 'El formato del correo electrónico no es válido.';

    } elseif (strlen($password) < 6) {
        $mensaje_de_error = 'La contraseña debe tener al menos 6 caracteres.';

    } else {
        $conexion = conectar_base_de_datos();

        // Verificamos si el email ya está registrado
        $consulta_verificar = $conexion->prepare("SELECT ID_usuario FROM `Usuario` WHERE `email` = ?");
        $consulta_verificar->execute([$email]);

        if ($consulta_verificar->fetch()) {
            $mensaje_de_error = 'Ese correo electrónico ya está registrado. Intentá iniciar sesión.';
        } else {
            // Encriptamos la contraseña por seguridad (RF de Seguridad)
            $password_encriptada = password_hash($password, PASSWORD_DEFAULT);

            // Insertamos el nuevo usuario con rol "Afiliado" (rol_id = 1) por defecto
            $consulta_insertar = $conexion->prepare(
                "INSERT INTO `Usuario` (`nombre`, `apellido`, `email`, `password_hash`, `rol_id`)
                 VALUES (?, ?, ?, ?, 1)"
            );
            $consulta_insertar->execute([$nombre, $apellido, $email, $password_encriptada]);

            // Obtenemos el ID recién creado e iniciamos sesión automáticamente
            $nuevo_id = $conexion->lastInsertId();
            $_SESSION['usuario_id']     = $nuevo_id;
            $_SESSION['usuario_nombre'] = $nombre . ' ' . $apellido;
            $_SESSION['usuario_rol']    = 'Afiliado';

            header('Location: faita.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Registrarse en FAITA - Foro Académico Interactivo">
    <title>FAITA - Crear cuenta</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #0056b3, #003d80);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .caja-registro {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 50px 40px;
            width: 100%;
            max-width: 440px;
        }

        .logo-seccion {
            text-align: center;
            margin-bottom: 28px;
        }

        .logo-seccion h1 {
            font-size: 38px;
            color: #0056b3;
            letter-spacing: 4px;
            font-weight: 900;
        }

        .logo-seccion p {
            color: #888;
            font-size: 13px;
            margin-top: 4px;
        }

        .campo-formulario { margin-bottom: 16px; }

        label {
            display: block;
            font-size: 13px;
            color: #555;
            margin-bottom: 5px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }

        input:focus { outline: none; border-color: #0056b3; }

        .boton-registrarse {
            width: 100%;
            padding: 14px;
            background: #0056b3;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 6px;
        }

        .boton-registrarse:hover { background: #004494; }

        .caja-error {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .enlace-login {
            text-align: center;
            margin-top: 16px;
            font-size: 14px;
            color: #666;
        }

        .enlace-login a { color: #0056b3; font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

    <div class="caja-registro">

        <div class="logo-seccion">
            <h1>FAITA</h1>
            <p>Crear una cuenta nueva</p>
        </div>

        <?php if ($mensaje_de_error): ?>
            <div class="caja-error"><?= htmlspecialchars($mensaje_de_error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <div class="campo-formulario">
                <label>Nombre</label>
                <input type="text"
                       name="nombre"
                       placeholder="Ej: Juan"
                       required
                       value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>">
            </div>

            <div class="campo-formulario">
                <label>Apellido</label>
                <input type="text"
                       name="apellido"
                       placeholder="Ej: Pérez"
                       required
                       value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>">
            </div>

            <div class="campo-formulario">
                <label>Correo electrónico</label>
                <input type="email"
                       name="email"
                       placeholder="tu@email.com"
                       required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="campo-formulario">
                <label>Contraseña (mínimo 6 caracteres)</label>
                <input type="password"
                       name="password"
                       placeholder="••••••••"
                       required>
            </div>

            <button type="submit" class="boton-registrarse">
                Crear cuenta
            </button>

        </form>

        <div class="enlace-login">
            ¿Ya tenés cuenta? <a href="login.php">Iniciá sesión</a>
        </div>

    </div>

</body>
</html>
