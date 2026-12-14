# Docker y despliegue gratuito

## Ejecutar en la computadora

Requiere Docker Desktop abierto. Copia `.env.example` como `.env` junto a `compose.yaml`, cambia las contraseñas locales si vas a guardar datos reales y ejecuta desde la carpeta del proyecto:

```powershell
docker compose up --build -d
```

Abre <http://localhost:8080>. El contenedor construye Vue, ejecuta Laravel con Apache y crea el esquema de MySQL. MySQL y los archivos subidos quedan en volúmenes de Docker.

La base local de Docker empieza vacía. La clave de Laravel y los archivos se conservan en volúmenes entre reinicios. Para crear un administrador local, cambia estas variables en el archivo `.env` de la raíz del proyecto (está excluido de Git):

```dotenv
RUN_INITIAL_ADMIN=true
INITIAL_ADMIN_EMAIL=tu-correo
INITIAL_ADMIN_PASSWORD=una-clave-de-al-menos-12-caracteres
```

Luego ejecuta `docker compose up --build -d`.

También puedes importar los datos locales con el respaldo de la sección de migración.

Para detener la aplicación conserva los datos con:

```powershell
docker compose down
```

`docker compose down -v` elimina también la base y los archivos locales guardados en los volúmenes.

## Preparar Render y TiDB Cloud

La configuración gratuita usa una sola aplicación Docker en Render y una base MySQL compatible en TiDB Cloud. Render suspende el servicio tras 15 minutos sin tráfico y no conserva archivos del disco local. TiDB Starter incluye cuotas gratuitas de almacenamiento y consultas; al agotarlas, bloquea nuevas conexiones hasta el siguiente mes. Esto sirve para demostración y uso ligero; revisa los [límites vigentes de Render](https://render.com/docs/free) y las [cuotas de TiDB](https://docs.pingcap.com/tidbcloud/serverless-limitations/) antes de depender de estos servicios.

1. Sube el proyecto a un repositorio GitHub. No subas `backend/.env`, ni los respaldos que se crean dentro de `migration/`.
2. En TiDB Cloud, crea una instancia **Starter / MySQL Compatible** y deja el límite de gasto en cero. Guarda el host, nombre de la base, usuario, contraseña y certificado CA; usa el puerto `4000`.
3. En Render, crea un Blueprint desde el repositorio. Render leerá `render.yaml` y construirá el `Dockerfile` de la raíz.
4. En el formulario inicial de Render, introduce los datos de TiDB. Render crea `APP_KEY` y ejecuta las migraciones. La primera petición puede tardar porque el servicio gratuito se despierta después de estar inactivo.

El frontend y la API se sirven bajo el mismo dominio; no hay que configurar CORS ni otro URL para Vue.

## Migrar la base MySQL local

La migración importa filas en el esquema que Laravel crea al arrancar Render. El respaldo incluye información personal y hashes de contraseñas; queda excluido de Git y Docker.

1. Desde la raíz, crea el respaldo de solo datos:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\migration\export-db.ps1
   ```

2. Descarga desde TiDB Cloud el certificado CA para conexiones TLS.
3. Ejecuta el importador y responde con el host, nombre de base, usuario, ruta de certificado y contraseña de TiDB:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\migration\import-tidb.ps1
   ```

El importador pregunta la contraseña de forma protegida y solo envía el SQL al host indicado. No comparte la base local con Render. El respaldo excluye `migrations`, ya que Render la crea al iniciar.

Después de importar, en Render configura `RUN_INITIAL_ADMIN=true`, `INITIAL_ADMIN_EMAIL` y `INITIAL_ADMIN_PASSWORD` (mínimo 12 caracteres), y despliega otra vez. Usa un correo nuevo que no exista entre los dos usuarios importados. El proceso crea ese administrador una sola vez; puedes dejar `RUN_INITIAL_ADMIN=true` porque la creación es idempotente.

## Conservar diplomas y evidencias

Render Free no conserva los archivos guardados en el disco local al reiniciar o desplegar. Para que los nuevos archivos no se pierdan, configura Cloudflare R2 antes de subir documentos:

1. Crea un bucket privado y una clave S3 de R2.
2. Agrega estas variables al servicio de Render:

   ```text
   PUBLIC_DISK_DRIVER=s3
   PUBLIC_DISK_VISIBILITY=private
   AWS_DEFAULT_REGION=auto
   AWS_BUCKET=<nombre del bucket>
   AWS_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
   AWS_ACCESS_KEY_ID=<clave>
   AWS_SECRET_ACCESS_KEY=<secreto>
   AWS_USE_PATH_STYLE_ENDPOINT=true
   ```

3. Guarda y despliega de nuevo. Los endpoints de descarga de la app leen desde el bucket privado.
4. Para copiar archivos anteriores al bucket, conserva en R2 las mismas rutas relativas que aparecen en la columna `archivo` de las tablas `diplomas` y `evidencias`.

R2 incluye hasta 10 GB-mes de almacenamiento estándar, 1 millón de operaciones de escritura y 10 millones de lecturas al mes; el excedente puede generar cargos. Consulta las [cuotas vigentes de R2](https://developers.cloudflare.com/r2/pricing/). La carpeta local actual no contiene los 18 archivos a los que apuntan esos registros. Cuando se ubique el respaldo original, copia esos archivos a R2 antes de abrir la app a usuarios.

## Límites de la versión gratis

- Render Free suspende el servicio tras 15 minutos sin tráfico y no proporciona disco persistente.
- TiDB Starter bloquea conexiones al alcanzar la cuota mensual de almacenamiento o consultas; la cuota se restablece al siguiente mes.
- Cloudflare R2 es gratis dentro de sus cuotas. La configuración de R2 es necesaria para conservar archivos entre reinicios de Render.
- La base importada conserva usuarios y hashes actuales; la cuenta nueva creada desde Render es adicional.
