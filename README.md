# AgendaWeb

Aplicación web integral para la gestión y organización de eventos personales. Desarrollada como proyecto académico integrador, permite a los usuarios registrados crear, consultar, editar y eliminar sus propios eventos de manera segura, clasificándolos por categorías y ofreciendo una experiencia de usuario moderna, responsiva y fluida.

## Características Principales

- **Autenticación y Autorización:** Sistema de registro e inicio de sesión seguro. Las contraseñas se almacenan utilizando hash (Bcrypt). Cada usuario solo puede acceder y modificar sus propios eventos.
- **Gestión de Eventos (CRUD):** Creación, lectura, actualización y eliminación de eventos con validación de datos en el servidor y el cliente.
- **Categorización:** Eventos clasificados en categorías normalizadas (Trabajo, Personal, Importante, Otro) con integridad referencial en la base de datos.
- **Búsqueda Avanzada:** Filtrado en tiempo real por texto (título o descripción) y por categoría, con persistencia de filtros.
- **Portabilidad de Datos:** Funcionalidad completa para exportar la agenda a un archivo JSON y restaurarla mediante importación validada.
- **API REST:** Endpoint (`api.php`) que expone los eventos del usuario en formato JSON, consumido internamente por una vista tipo SPA (Single Page Application).
- **Diseño Moderno:** Interfaz basada en la filosofía de diseño iOS (Glassmorphism), con efectos de desenfoque, transiciones suaves y total adaptabilidad a dispositivos móviles.

## Stack Tecnológico

- **Backend:** PHP 8+ (Programación procedural)
- **Base de Datos:** MySQL (Gestión mediante sentencias preparadas con MySQLi)
- **Frontend:** HTML5, CSS3 (Variables, Flexbox, Grid, Backdrop-filter), JavaScript Vanilla (ES6+)
- **Servidor de Desarrollo:** PHP Built-in Server (`php -S`)
- **Despliegue:** InfinityFree

## Estructura de la Base de Datos

El modelo relacional garantiza la integridad de los datos:
1. `usuarios`: Almacena las credenciales y datos del usuario.
2. `categoria`: Tabla de referencia para los tipos de eventos.
3. `eventos`: Registra los eventos, vinculados al usuario mediante una clave foránea con `ON DELETE CASCADE`, y a la categoría con `ON DELETE RESTRICT`.

## Instalación y Configuración Local

Sigue estos pasos para ejecutar el proyecto en tu entorno de desarrollo:

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/CristianRo292/agenda-web-php.git
   cd agenda-web ```
   
2. **Configurar la Base de Datos:**
    Crea una base de datos en tu gestor local (ej. phpMyAdmin o MySQL Workbench) e importa los scripts en el siguiente orden:

        db.sql (Estructura inicial)

        migracion_p5.sql (Categorías)

        migracion_p8.sql (Usuarios y relaciones)

3. **Configurar la Conexión:**
    Renombra el archivo conexion.ejemplo.php a conexion.php dentro de la carpeta data/ y actualiza las credenciales con las de tu entorno local:
    PHP

    <?php
    $host = 'localhost';
    $user = 'root';$pass = 'tu_contraseña';
    $db   = 'agenda';

    $mysqli = new mysqli($host, $user,$pass, $db);$mysqli->set_charset('utf8mb4');

        Nota: Este archivo está incluido en .gitignore y no debe subirse al repositorio.

4. **Ejecutar el Servidor:**
    Inicia el servidor de desarrollo de PHP desde la raíz del proyecto:
    Bash

    php -S localhost:8000

    Acceder a la Aplicación:
    Abre tu navegador y visita: http://localhost:8000/dashboard.php

5. **Despliegue en Producción**

El proyecto se encuentra desplegado y operativo en un entorno de hosting compartido. Para replicar el despliegue:

    Subir los archivos del proyecto al directorio htdocs del servidor.

    Crear la base de datos en el panel de control del hosting e importar los scripts SQL.

    Actualizar el archivo data/conexion.php con las credenciales proporcionadas por el hosting.

6. **URL en Vivo**

Puedes probar la aplicación en el siguiente enlace: https://cristian-daw-agenda.rf.gd/index.html 

**Autor**

- ***Desarrollado por Cristian Rodríguez***

-***Estudiante de Ingeniería en Informática***

-***Octubre - Noviembre, 2026***