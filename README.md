Descripción del Proyecto
FAITA es una plataforma web desarrollada en PHP puro (con enfoque procedimental y estructura modular) que funciona como un repositorio académico para estudiantes. Permite a los usuarios registrarse, iniciar sesión y compartir recursos educativos (apuntes, trabajos prácticos, PDFs, imágenes, etc.) clasificados por materias.

1. Archivos Principales
index.php: Archivo de entrada. Simplemente redirige a faita.php(la interfaz principal).
conexion.php: Contiene la función conectar_base_de_datos()que utiliza PDO para establecer la conexión con la base de datos MySQL de forma segura.
registro.phpylogin.php : Manejan la autenticación de usuarios. Utilizan consultas preparadas para evitar inyecciones SQL y manejan la sesión mediante $_SESSION.
faita.php: Es el controlador central de la aplicación una vez logueado. En lugar de tener el HTML de todas las vistas aquí, este archivo importa dinámicamente el contenido de la carpeta modulos/según el parámetro ?vista=que recibe por URL (ej. ?vista=explorar, ?vista=perfil).
ver_archivo.php: Se encarga de mostrar el detalle completo de un archivo específico subido por un usuario, manejar las vistas previas (si es PDF o Imagen), procesar las valoraciones, los reportes y contar las descargas.
2. Módulos ( modulos/)
La lógica de visualización y consultas está contenida en la carpeta modulos/:

consultas.php: Centraliza TODAS las consultas SELECTa la base de datos. Esto es clave porque si la estructura de la base de datos cambia, solo hay que modificar este archivo.
acciones.php: Centraliza las operaciones de escritura/modificación ( INSERT, UPDATE, DELETE) en la base de datos (ej. subir archivos, borrar usuarios).
vista_*.php: Archivos que contienen únicamente el código HTML/PHP necesario para mostrar una sección específica (ej. vista_explorar.phpmuestra el grid de archivos, vista_usuarios.phpmuestra la tabla de administración).
3. Seguridad Implementada
Consultas Preparadas (PDO) : Todas las consultas a la base de datos utilizan prepare()y execute(), lo que neutraliza los ataques de inyección SQL.
Manejo de Sesiones : Se valida $_SESSION['usuario_id']antes de permitir el acceso a áreas protegidas o realizar acciones (subir archivos, valorar, etc.).
capturas de scripts HTML : Se utiliza htmlspecialchars()siempre que se imprime información ingresada por los usuarios en la pantalla (como nombres, títulos de archivos, etc.) para prevenir ataques XSS (Cross-Site Scripting).
Instrucciones para la instalación y ejecución del proyecto Faita
Requisitos : Tener instalado XAMPP (con Apache y MySQL activados).
Archivos : Descomprimir este archivo .zipy copiar todos los archivos dentro de la carpetaC:\xampp\htdocs\faita
Base de Datos :
Abrir http://localhost/phpmyadmin/.
Crear una base de datos.
Importar el archivo SQL con la estructura de la base de datos (tablas Usuario, Archivos, Materia, etc.).
En caso de que el nombre de la BD sea distinto, modifique las credenciales en el archivo conexion.php.
Ejecución : Entrar desde el navegador a http://localhost/faita/(o la ruta donde lo hayan guardado dentro de htdocs).
