# Historial de Modificaciones - Base de Datos (faita_db)

**Fecha:** 11 de Mayo de 2026
**Objetivo:** Refactorización y optimización del esquema relacional en base a las correcciones y observaciones de la cátedra.

## 1. Independencia de la Entidad Año Académico
* **Antes:** El año de cursada se manejaba como un atributo `Año_curso` de tipo cadena de texto (`varchar`) estático dentro de la tabla `materia`.
* **Después:** Se extrajo a una nueva entidad independiente llamada **`año_academico`** (con sus atributos `id_año` y `descripcion`).
* **Relación:** Se añadió la clave foránea `año_academico_id` en la tabla `materia`.
* **Justificación:** Mejora la escalabilidad y normalización. Permite gestionar y asociar información o reglas específicas a cada año de cursada sin generar redundancia en las materias.

## 2. Reemplazo de Tipos ENUM por Tablas Parametrizadas
* **Antes:** Se utilizaba el tipo de dato `ENUM` para gestionar roles en la tabla `usuario` (`Rol enum('Afiliado','Moderador','Administrador')`) y estados en la tabla `reporte` (`Estado enum('Pendiente','Resuelto')`).
* **Después:** Se crearon las tablas paramétricas independientes **`rol_usuario`** y **`estado_reporte`**. En las tablas originales (`usuario` y `reporte`) se reemplazaron los atributos ENUM por claves foráneas (`rol_id` y `estado_id` respectivamente).
* **Justificación:** Uso excesivo de ENUM limita la escalabilidad. Con el nuevo modelo relacional, añadir un nuevo rol o estado no requiere una alteración estructural de la base de datos (`ALTER TABLE`), sino una simple inserción de un registro (`INSERT`).

## 3. Optimización de Nombres de Atributos (Claridad)
* **Antes:** La tabla `archivos` poseía el atributo ambiguo `tipo_rec`.
* **Después:** Se renombró el atributo a **`tipo_recurso`**.
* **Antes:** La tabla `carrera` tenía el atributo mal escrito `Año_curs`.
* **Después:** Se corrigió a **`Año_curso`**.
* **Justificación:** Se aplican buenas prácticas de nomenclatura para garantizar que la estructura sea autodocumentada y de fácil comprensión para otros desarrolladores.

## 4. Mejora en la Seguridad de Usuarios
* **Antes:** La contraseña se almacenaba en un campo llamado `password`, lo cual puede inferir almacenamiento en texto plano.
* **Después:** El campo fue renombrado a **`password_hash`**.
* **Justificación:** Refleja la práctica de seguridad estándar de la industria (guardar contraseñas encriptadas/hasheadas).

## 5. Eliminación de Redundancia de Datos
* **Antes:** La tabla `usuario` contenía un atributo `puntaje` estático, mientras que existía paralelamente una tabla `valoración` asociada a cada usuario.
* **Después:** Se eliminó el campo `puntaje` de la tabla `usuario`.
* **Justificación:** Almacenar el puntaje directamente en el usuario generaba redundancia y posibles inconsistencias de datos, ya que el puntaje real de un usuario debe ser el resultado dinámico o calculado de sus registros en la tabla `valoración`.

---
*Nota: Adicionalmente, se aseguró que todos los nombres de los nuevos atributos relacionados al "año" utilizaran la "Ñ" (`año_academico`, `id_año`) para mantener la consistencia idiomática solicitada.*
