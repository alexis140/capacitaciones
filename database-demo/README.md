# Base de datos de demostracion

Incluye un archivo SQLite listo para copiar y un volcado SQL para SQLite.
Contiene exclusivamente datos de demostracion, sin cuentas, contrasenas reales ni documentos personales.

## SQLite
Copiar capacitaciones_demo.sqlite a backend/database/database.sqlite.
En backend/.env configurar DB_CONNECTION=sqlite y DB_DATABASE con la ruta absoluta al archivo.
Generar APP_KEY con php artisan key:generate y configurar las variables INITIAL_ADMIN_EMAIL e INITIAL_ADMIN_PASSWORD; luego ejecutar php artisan db:seed --class=AdminSeeder para crear un administrador propio.

## MySQL / MariaDB
Crear una base vacia en phpMyAdmin (por ejemplo capacitaciones_itcha_demo).
Configurar DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en backend/.env.
Ejecutar composer install, php artisan key:generate y php artisan migrate --seed desde backend.
No importar el volcado SQLite directamente en MySQL: las migraciones Laravel crean la estructura compatible.
Los registros de diplomas y evidencias de ejemplo apuntan a archivos placeholder que no se incluyen.