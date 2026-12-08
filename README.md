# Sistema de Biblioteca — Programación Web II

Aplicación web en **PHP procedural**, **MySQL (`mysqli`)** y **Bootstrap** para gestionar libros, préstamos, usuarios y consultas[cite: 3, 4, 5].

## Funcionalidades

- **Login, registro y roles**: autenticación de usuarios, validación de duplicados y control de acceso para los roles `administrador` y `socio`[cite: 4].
- **Gestión de libros (`gestionLibros.php`)**: alta y edición desde formulario único, eliminación con captura de error de clave foránea si el libro tiene préstamos asociados, paginación y control de stock total y disponible.
- **Catálogo (`catalogo.php`)**: búsqueda por título o autor (`LIKE`), paginación, pedido de préstamo con descuento de stock y devolución a 7 días, redirigiendo por `GET` para evitar reenvío de `POST`.
- **Préstamos (`prestamos.php`)**: consulta de préstamos activos/registrados del socio.
- **Contacto (`contacto.php`)**: validación de campos y correo, conservación de valores ante errores y simulación de envío en pantalla[cite: 4].

## Estructura del proyecto

- `config/conexion.php`: conexión a MySQL con `mysqli`[cite: 5].
- `includes/`: funciones auxiliares (`funciones.php`), `header.php` y `footer.php`.
- `database/biblioteca_db`: script de base de datos `biblioteca_db`.
- `index.php`: inicio con accesos según sesión y rol[cite: 4].
- `gestionLibros.php`: CRUD y paginación de libros para `administrador`[cite: 4].
- `catalogo.php`: búsqueda, paginación y préstamos para `socio`[cite: 4].
- `prestamos.php`: préstamos del socio.
- `contacto.php`: formulario de contacto simulado[cite: 4].

## Puesta en marcha en XAMPP

1. Copiar la carpeta del proyecto en `htdocs` (por ejemplo, `C:\xampp\htdocs\biblioteca-php`).
2. Encender **Apache** y **MySQL** en XAMPP.
3. Importar el script de `database/biblioteca_db` en MySQL y revisar la conexión en `config/conexion.php`.
4. Abrir `http://localhost/biblioteca-php/` en el navegador.