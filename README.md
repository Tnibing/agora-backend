# Ágora Noticias — Backend (API + panel de administración)

Laravel 12 + Sanctum (API REST para la web pública) + Backpack 6 (panel de administración en `/admin`).
La web pública (Vue) está en el repositorio `agora-frontend`.

## Roles

| Rol | Web pública | Panel `/admin` |
|---|---|---|
| `user` | Leer, comentar, editar/borrar sus comentarios, gestionar su perfil | Sin acceso |
| `editor` | Igual que `user` | **Solo sus propias noticias** (crear, ver, editar, borrar) y moderar los comentarios de sus noticias |
| `admin` | Igual que `user` | Todo: usuarios, categorías, peticiones de eliminación, todas las noticias y comentarios |

El autor de una noticia es siempre el usuario que la crea (se asigna en el servidor).
Un administrador no puede borrarse ni quitarse el rol de administrador a sí mismo, y el
**último administrador** nunca puede eliminarse ni perder el rol (lo impide el propio modelo `User`).
Si se elimina a un editor o administrador, sus noticias se conservan y muestran «Borrado» como autor.

## Sin servicio de correo

La aplicación no envía correos: el email solo sirve para iniciar sesión. No hay recuperación de
contraseña ni verificación de email. Si alguien olvida su contraseña, un administrador le asigna
una nueva desde **Panel → Usuarios → Editar** (campo «Contraseña»). `MAIL_MAILER=log` puede quedarse así.

## Primer administrador

`php artisan db:seed` crea un **administrador de prueba** (`admin@example.com`) con una contraseña
aleatoria que se muestra **una sola vez** en la consola. Para entregar el sitio:

1. Da esas credenciales al administrador real.
2. Inicia sesión en `/admin` con ellas y en **Usuarios → Añadir** crea su cuenta con el rol «Administrador».
3. Cierra sesión, entra con la cuenta nueva y elimina el administrador de prueba.
   (Un administrador no puede eliminarse a sí mismo, por eso se hace desde la cuenta nueva.)

## Requisitos

- PHP 8.2+ con `pdo_mysql`, `mbstring`, `dom`, `fileinfo`, `gd`
- Composer, MySQL 8
- Licencia de **Backpack PRO** (paquete de pago, se usa para filtros y el editor WYSIWYG).
  Las credenciales van en `auth.json` (nunca se suben al repositorio). La versión instalada
  está fijada en `composer.lock` (2.2.36); versiones posteriores necesitan renovar la licencia.

## Instalación (desarrollo)

```bash
cp .env.example .env          # y rellena DB_*
composer install
php artisan key:generate
php artisan migrate --seed    # crea el administrador de prueba (muestra su contraseña)
php artisan storage:link
php artisan serve
```

Con Docker (Laravel Sail, solo desarrollo): `./vendor/bin/sail up -d` y anteponer `./vendor/bin/sail` a los comandos.

## Puesta en producción (Hostinger)

Docker/Sail es solo para desarrollo. En Hostinger (plan con SSH: Premium, Business o Cloud):

**Esquema:** la web pública en `tu-dominio.es` (repositorio `agora-frontend`) y esta API + panel en
un subdominio, por ejemplo `api.tu-dominio.es`.

1. **hPanel → PHP:** versión 8.2 o superior, con `pdo_mysql`, `mbstring`, `dom`, `fileinfo`, `gd`, `intl`.
2. **hPanel → Bases de datos MySQL:** crea la base de datos y el usuario. En Hostinger `DB_HOST` suele ser `localhost`.
3. **hPanel → Dominios → Subdominios:** crea `api.tu-dominio.es`. Si puedes elegir su carpeta,
   apúntala a la carpeta `public/` del proyecto. Si no, sube el proyecto entero a la carpeta del
   subdominio y copia `deploy/hostinger-root.htaccess` como `.htaccess` en la raíz del proyecto
   (redirige todo a `public/` y bloquea `.env`). Activa el **SSL** del subdominio.
4. **Sube el código** (git clone por SSH o el gestor de archivos), sin `vendor/` ni `node_modules/`.
5. **`.env`** en el servidor (a partir de `.env.example`):
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://api.tu-dominio.es
   FRONTEND_URL=https://tu-dominio.es
   LOG_LEVEL=warning
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=...   DB_USERNAME=...   DB_PASSWORD=...
   ```
6. **Por SSH**, en la carpeta del proyecto:
   ```bash
   # Backpack PRO es privado: credenciales de tu licencia (se guardan fuera del proyecto)
   composer config --global http-basic.backpackforlaravel.com TU_TOKEN TU_PASSWORD
   composer install --no-dev --optimize-autoloader
   php artisan key:generate           # solo la primera vez
   php artisan migrate --force
   php artisan db:seed --force        # solo la primera vez: administrador de prueba (ver abajo)
   php artisan storage:link           # imágenes subidas (el enlace del repo apunta a una ruta de Sail)
   php artisan basset:cache           # descarga los CSS/JS del panel de administración
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Tras cada actualización: `git pull`, `composer install --no-dev -o`, `php artisan migrate --force`
   y de nuevo los tres `*:cache`.
7. **hPanel → Avanzado → Cron Jobs:** cada minuto
   `/usr/bin/php /home/USUARIO/ruta/al/proyecto/artisan schedule:run`
   (borra cada día los tokens de sesión caducados).
8. **Copias de seguridad:** activa las de hPanel e incluye la base de datos y `storage/app/public` (imágenes).

Notas:
- Si `composer` no puede descargar Backpack PRO (error 402), la licencia no cubre versiones nuevas:
  `composer install` usa la versión fijada en `composer.lock` (2.2.36), que sí cubre. No ejecutes
  `composer update` en el servidor.
- Si activas la CDN de Hostinger o Cloudflare delante de la API, configura los proxies de confianza
  (`trustProxies` en `bootstrap/app.php`); si no, el límite de intentos de login se aplicaría a la IP de la CDN.

## Tests

```bash
php artisan test
```

Usan SQLite en memoria (necesita la extensión `pdo_sqlite`; la imagen de Sail ya la trae).
Cubren la API pública, autenticación, comentarios y los permisos del panel por rol.

## API

Todas las rutas llevan el prefijo `/api`. Las marcadas con 🔒 requieren `Authorization: Bearer <token>`.

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/articles/main` | Últimas 10 noticias |
| GET | `/articles/{id}` | Noticia con comentarios y respuestas |
| GET | `/articles/category/{nombre}` | Noticias de una categoría |
| GET | `/tags` | Categorías |
| POST | `/user` | Registro (devuelve token). Límite: 10/hora por IP |
| POST | `/login` | Inicio de sesión (devuelve token). Límite: 5/min por email+IP |
| POST | `/logout` 🔒 | Revoca el token actual |
| GET | `/user` 🔒 | Perfil propio |
| PATCH | `/user` 🔒 | Actualizar perfil (nombre, email, contraseña, imagen `user_image_url`) |
| GET/POST/DELETE | `/user/delete-request` 🔒 | Consultar / solicitar / cancelar la eliminación de la cuenta |
| POST | `/comments` 🔒 | Comentar (`article_id`, `content`, `parent_id` opcional) |
| PATCH | `/comments/{id}` 🔒 | Editar un comentario propio |
| DELETE | `/comments/{id}` 🔒 | Borrar un comentario propio (y sus respuestas) |

Las respuestas públicas nunca incluyen el email ni el rol de los usuarios.
El HTML de las noticias se limpia (sin scripts, eventos ni iframes) al guardarlo y al servirlo.
Los tokens caducan a los 7 días (`SANCTUM_EXPIRATION`).
