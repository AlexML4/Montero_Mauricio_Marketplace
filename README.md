# Marketplace México

Aplicación académica de comercio electrónico con Angular 21, Laravel 12 y PostgreSQL. Incluye catálogo dinámico, búsqueda y filtro, autenticación con contraseña cifrada, roles, carrito con cantidades, CRUD administrativo y pedidos persistentes.

## Preparación local

Requisitos: PHP 8.2 con `pdo_pgsql`, Composer, Node.js y PostgreSQL. En esta instalación de Windows hay que descomentar `extension=pdo_pgsql` y `extension=pgsql` en `C:\Program Files\Ampps\php\php.ini` y reiniciar la consola/servidor.

1. Crea en PostgreSQL una base llamada `marketplace_mexico`.
2. Copia `BACKEND/.env.example` a `BACKEND/.env` y completa `DB_USERNAME`, `DB_PASSWORD` y `SEED_ADMIN_PASSWORD`. No publiques ese archivo.
3. Desde `BACKEND`, ejecuta `composer install`, `php artisan key:generate` y `php artisan migrate --seed`. En Windows con AMPPS inicia la API directamente con `php -S 127.0.0.1:8000 -t public public/index.php`; así se evita que `artisan serve` deje procesos PHP hijos ocupando el mismo puerto.
4. Desde `FRONTEND`, ejecuta `npm install` y `npm start` (también funciona `ng serve`; ambos cargan `proxy.conf.json`).
5. Abre `http://localhost:4200`. El proxy de desarrollo conecta `/api` con Laravel en `http://127.0.0.1:8000`.

Si cambias `angular.json`, `proxy.conf.json` o las extensiones de PHP, detén y vuelve a iniciar ambos servidores; el proceso activo no recarga esas configuraciones automáticamente.

El usuario administrador se crea sólo cuando `SEED_ADMIN_PASSWORD` tiene un valor en el `.env` local. El correo predeterminado es `admin@ut.edu.mx`, pero la contraseña nunca queda escrita en Git.

## Imágenes de Google Drive

La columna `productos.imagen_url` guarda únicamente una referencia HTTPS. Para usar Drive, comparte cada archivo para que cualquier persona con el enlace pueda verlo y registra una URL que entregue la imagen directamente. Si la institución restringe el uso público, usa el mecanismo autorizado por su cuenta; no agregues credenciales al repositorio.

## Producción

- Backend: configura `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `FRONTEND_URL`, PostgreSQL y una `APP_KEY` segura; ejecuta migraciones con `php artisan migrate --force`.
- Frontend: cambia `FRONTEND/public/config.js` para indicar la URL pública de la API antes de compilar con `npm run build`. Si comparten dominio, conserva `/api`.
- Publica sólo `FRONTEND/dist` y el directorio público de Laravel. Protege `.env` y fuerza HTTPS.

La guía práctica del examen está en [docs/GUIA_EXAMEN.md](docs/GUIA_EXAMEN.md) y el esquema PostgreSQL reconstruible en [database/schema.sql](database/schema.sql).
