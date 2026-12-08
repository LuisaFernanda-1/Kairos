# Despliegue de Kairos en un hosting

La base de datos sale limpia: sin productos, clientes, facturas, compras ni auditoría.
Solo trae el usuario administrador **admin@kairos.com**.

La contraseña inicial **no se publica en este documento**:

- Si instalas con consola (`php artisan db:seed`), la contraseña temporal aparece una sola vez
  en la pantalla. Cópiala en ese momento.
- Si importas `kairos_limpia.sql`, pide la contraseña inicial a quien preparó el archivo.

**El administrador inicial debe cambiar la contraseña en el primer ingreso:** Kairos lo obliga
y no deja usar el sistema hasta hacerlo. Lo mismo pasa con cada usuario nuevo que cree un
administrador y con quien reciba una contraseña asignada por un administrador.

### Regenerar `kairos_limpia.sql`

Cada vez que se agreguen migraciones, el archivo debe regenerarse (si no, quien instale sin
consola tendrá una base desactualizada). En el computador de desarrollo, con MySQL encendido:

```bash
php artisan kairos:exportar-sql-limpio
```

El comando crea una base temporal, corre todas las migraciones y el seeder, la exporta con
`mysqldump` y la borra; no toca la base del `.env`. Muestra **una sola vez** la contraseña temporal
del administrador: guárdala para entregarla a quien instale. Si `mysqldump` no está en el PATH ni en
`C:/xampp/mysql/bin`, indica la ruta con `--mysqldump=...` o `KAIROS_MYSQLDUMP` en el `.env`.

## 1. Requisitos del hosting

- PHP **8.2 o superior**, con las extensiones: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
  `xml`, `dom`, `ctype`, `fileinfo`, `bcmath`, `zip` (Excel) y `gd` (recomendada para los PDF).
- MySQL 5.7+ o MariaDB 10.3+.
- Poder apuntar el dominio a la carpeta `public/` del proyecto.

## 2. Preparar los archivos (en este computador)

```bash
composer install --no-dev --optimize-autoloader
```

Sube **todo el proyecto** menos:

- `.env`, `.env.testing` (el `.env` del hosting se crea allá, paso 4)
- `node_modules/`, `tests/`, `.git/`

La carpeta `vendor/` **sí** se sube si el hosting no tiene Composer por consola.

## 3. Base de datos

Crea una base de datos y un usuario en el panel del hosting (en cPanel: *Bases de datos MySQL*).
Luego usa **una** de estas dos opciones:

- **Sin consola:** en phpMyAdmin, importa `kairos_limpia.sql` en la base nueva.
- **Con consola (SSH):**
  ```bash
  php artisan migrate --force
  php artisan db:seed --force
  ```

## 4. Archivo `.env` en el hosting

Copia `.env.example` como `.env` y completa:

```
APP_URL=https://tu-dominio.com
DB_HOST=...        (normalmente localhost)
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...
```

Revisa también los datos de la empresa (`KAIROS_*`), que se imprimen en facturas y reportes.
Deja siempre `APP_ENV=production` y `APP_DEBUG=false`: con `true` los errores muestran datos internos.
Con el sitio en https deja `SESSION_SECURE_COOKIE=true` (ya viene así): la sesión no viaja por http.
Si todavía no tienes certificado SSL, ponlo en `false` mientras tanto o no podrás iniciar sesión.

Genera la clave de la aplicación:

```bash
php artisan key:generate
```

Si no hay consola, genera la clave en este computador con `php artisan key:generate --show`
y pégala en `APP_KEY=` del `.env` del hosting.

## 5. Carpeta pública y permisos

- El dominio debe apuntar a **`public/`**, no a la raíz del proyecto. Si se apunta a la raíz,
  cualquiera podría descargar el `.env` con las contraseñas.
- `storage/` y `bootstrap/cache/` deben tener permiso de escritura para el servidor web (755 o 775).

## 6. Optimizar (con consola)

Correr después de cada actualización del código:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Si cambias el `.env`, vuelve a correr `php artisan config:cache`.

## 7. Tarea programada (cron)

Depura cada mes la auditoría antigua (conserva 2 años, `KAIROS_AUDITORIA_RETENCION_DIAS`).
En cPanel → *Cron Jobs*, agrega una tarea cada minuto:

```
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

Si el hosting no permite cron, el sistema funciona igual; solo no se depura la auditoría.

## 8. Comprobar

1. Abre `https://tu-dominio.com/login` y entra con el administrador.
2. Kairos te pide cambiar la contraseña: hazlo antes de seguir.
3. Crea un producto, un cliente y una factura de prueba real, y ábrela en PDF.
   La primera factura sale con el número **#0001**.
4. Configura copias de seguridad automáticas de la base de datos en el panel del hosting.

## Respaldos de los datos de prueba

Los datos de prueba no están en el proyecto. Quedaron fuera de él, en
`Escritorio\Kairos_respaldos_pruebas\`, y no hace falta subirlos.
