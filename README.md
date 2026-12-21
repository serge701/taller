# Taller Mecánico Reyes

Sistema de administración para un taller mecánico: clientes, servicios, ventas,
trabajos largos (reparaciones), reportes y usuarios. PHP puro con arquitectura
MVC ligera (sin framework), MySQL, AdminLTE4 + Bootstrap 5 + DataTables (vía CDN).

## Requisitos

- PHP 8.1+ con extensiones `pdo_mysql` y `gd`
- MySQL / MariaDB
- Apache con `mod_rewrite` habilitado (usa `.htaccess`)

## Instalación

1. Copia `.env.example` a `.env` y ajusta los valores (base de datos, `APP_DEBUG`, etc).
2. Crea la base de datos vacía (la que pusiste en `DB_NAME`) y aplica todas las
   migraciones con el runner:

   ```
   php migrate.php
   ```

   Aplica en orden los `migrations/NNN_*.sql` pendientes y los registra en la
   tabla `_migraciones`, así que se puede volver a correr cuando sea: solo
   aplica lo nuevo. Ver "Migraciones y deploy" abajo.

3. Apunta el document root del sitio (o un alias de Apache) a esta carpeta.
4. Asegúrate de que el usuario del servidor web pueda escribir en:
   - `storage/logs/`
   - `assets/img/avatars/`
5. Entra a `/login` con el usuario inicial `admin` / `admin123` y **cambia la
   contraseña de inmediato** desde "Mi Perfil".
6. Ve a **Configuración** (menú Administración) y captura los datos reales del
   negocio (nombre, RFC, dirección, teléfono, email) — se usan junto al logo y
   en el recibo impreso de las ventas.

## Estructura

```
app/Core/         Router, Auth, Database (PDO), Config, Csrf, helpers globales
app/Controllers/  Un controlador por recurso (Cliente, Servicio, Venta, Trabajo, ...)
app/Models/       Acceso a datos (extienden BaseModel)
app/Views/        Vistas PHP planas, layouts/ y partials/ compartidos
migrations/       SQL versionado, aplicar en orden
routes.php        Todas las rutas de la app
```

## Roles

- **Admin**: acceso total, incluye Usuarios, Reportes y Configuración.
- **Usuario**: operación diaria (clientes, servicios, ventas, trabajos, reportes),
  sin las cifras financieras generales del Dashboard (semana/mes/año).

## Migraciones y deploy

Cada cambio de estructura de la base de datos va en un archivo nuevo
`migrations/NNN_descripcion.sql` (número consecutivo). **Nunca se edita una
migración que ya se corrió en algún lado**: se crea otra.

```
php migrate.php                     # aplica las pendientes
php migrate.php --estado            # lista aplicadas / pendientes, sin tocar nada
php migrate.php --stamp-hasta=019   # marca hasta la 019 como aplicadas SIN correrlas
php migrate.php --stamp             # marca todas las pendientes como aplicadas SIN correrlas
```

- Usa la conexión del `.env`, así que cada entorno lleva su propio registro.
- Se detiene en el primer error.
- Ignora los archivos que empiezan con `_` (p. ej. `_diagnostico.sql`, que solo
  lee y reporta qué cambios tiene una BD) y las líneas `USE taller;` de los
  archivos viejos.
- Si la BD ya tiene tablas pero nunca ha usado el runner, se niega a correr y
  pide estampar primero, para no re-aplicar migraciones viejas.
- Solo funciona por terminal: por web responde 404.

### Deploy en el servidor

```
~/taller.ninubo.com/deploy.sh
```

Hace `git pull origin main` y luego `php migrate.php`.
