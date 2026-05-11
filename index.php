<?php
// Punto de entrada: redirige a la interfaz principal si hay sesión, o al login si no.
session_start();
if (isset($_SESSION['usuario_id'])) {
    header('Location: faita.php');
} else {
    header('Location: login.php');
}
exit;
?>
