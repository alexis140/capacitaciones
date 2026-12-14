# Sistema de Gestión de Capacitaciones ITCHA

El proyecto tiene dos partes: `frontend` es la aplicación que se usa en el navegador y `backend` es el servidor que valida y entrega los datos.

## Estructura

```text
frontend/src/
├── views/                 Pantallas, agrupadas por área
│   ├── auth/               Inicio de sesión
│   ├── dashboard/          Inicio del sistema
│   ├── people/             Colaboradores y usuarios
│   ├── training/           Capacitaciones e inscripciones
│   ├── records/            Diagnósticos, diplomas y evidencias
│   └── reports/            Reportes
├── components/
│   ├── forms/              Formularios reutilizables
│   ├── data/               Tablas y tarjetas de datos
│   └── notifications/      Avisos y notificaciones
├── layouts/                Menú y estructura general
├── router/                 Direcciones y acceso a pantallas
├── stores/                 Sesión y datos compartidos
├── services/               Comunicación con el servidor y archivos
├── composables/            Funciones reutilizables de Vue
├── styles/                 Estilos de la aplicación
└── main.js y App.vue        Entradas principales de la interfaz

backend/
├── routes/                 Direcciones de la API
├── app/Http/Controllers/   Acciones para cada petición
├── app/Http/Requests/      Validación de datos recibidos
├── app/Http/Resources/     Formato de respuestas de la API
├── app/Models/             Modelos de la base de datos
├── app/Services/           Tareas compartidas, como exportar reportes
└── database/               Migraciones, seeders e importaciones
```

## Inicio de sesión

El formulario está en `frontend/src/views/auth/LoginView.vue`. Al enviarlo, llama a `frontend/src/stores/auth.js`, que usa `frontend/src/services/api.js` para enviar `POST /api/login`. La ruta está en `backend/routes/api.php`; `backend/app/Http/Controllers/AuthController.php` procesa el acceso y `backend/app/Http/Requests/LoginRequest.php` valida los campos.

## Reportes

El menú de `frontend/src/layouts/AdminLayout.vue` abre `/reportes`. `frontend/src/router/index.js` carga `frontend/src/views/reports/ReportesView.vue`. Allí, `fetchReporte(id)` consulta los datos y `exportar(formato)` solicita la descarga. Las direcciones están en `backend/routes/api.php`, la información se prepara en `backend/app/Http/Controllers/ReporteController.php` y los archivos PDF/Excel en `backend/app/Services/ReporteExportService.php`.

## Dónde hacer cambios

- Apariencia de una pantalla: el archivo correspondiente dentro de `frontend/src/views/`.
- Campos o ventanas de formulario: `frontend/src/components/forms/`.
- Tablas o tarjetas: `frontend/src/components/data/`.
- Menú y navegación: `frontend/src/layouts/` y `frontend/src/router/`.
- Lógica de sesión o datos compartidos: `frontend/src/stores/`.
- Dirección o resultado de una petición: `backend/routes/` y el controlador correspondiente.
- Validación de una petición: `backend/app/Http/Requests/`.
- Datos o relaciones de base de datos: `backend/app/Models/` y `backend/database/`.

## Docker y despliegue

Consulta [DESPLIEGUE.md](DESPLIEGUE.md) para ejecutar el sistema con Docker Compose, crear el despliegue gratuito en Render y TiDB Cloud, y migrar los datos.

## Respaldo de capacitaciones

Desde el directorio `backend`, ejecuta `php artisan capacitaciones:respaldar`.
El entorno requiere PostgreSQL y un `pg_dump` compatible con la versión del
servidor. El ZIP queda en `backend/storage/app/private/respaldos` e incluye
`base-de-datos.dump`, evidencias y diplomas, y un manifiesto de archivos no
disponibles. Si falta algún archivo registrado, el comando conserva el respaldo
parcial e informa un código de salida de error.

Para un respaldo consistente, ejecútalo durante una ventana sin cambios y
guarda el ZIP en almacenamiento privado persistente. Para comprobarlo, usa
`pg_restore --list base-de-datos.dump` después de extraerlo. Para restaurar,
usa una base PostgreSQL vacía y copia el contenido de `documentos` al disco
`public` de Laravel, conservando las rutas.
