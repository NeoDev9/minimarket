# Inicio rápido

Guía para instalar el proyecto en local y levantar Laravel junto con Vite.

## Requisitos

- PHP 8.3+ dentro de la serie compatible con `^8.3` y Composer 2.
- Node.js y npm.
- SQLite (configurado por defecto) o una base de datos compatible configurada en `.env`.

## Instalación

Desde la raíz del proyecto, ejecuta en PowerShell:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
```

La configuración del archivo `.env` está descrita en [Configuración](CONFIGURACION.md).
El seeder carga dos tiendas demo; cada una tiene un administrador y dos cajeros,
además de su catálogo y datos de demostración.

## Iniciar la aplicación

Abre dos terminales desde la raíz del proyecto.

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

Terminal 3 (métricas locales de CPU, memoria y disco):

```powershell
php artisan pulse:check
```

Visita `http://localhost:8000`.
Un superadministrador puede abrir el panel en `http://localhost:8000/pulse`.
El proceso `pulse:check` debe mantenerse bajo un supervisor en producción; no
dejes una terminal manual como solución permanente.

## Despliegue con Docker Compose

El `Dockerfile` crea una imagen de producción con `serversideup/php:8.5-fpm-nginx-bookworm`.
El Compose está preparado para Dokploy: espera la red externa `dokploy-network`,
no publica puertos al host y deja que el proxy de Dokploy exponga `app` en el
puerto interno `8080`.

Antes del primer despliegue, prepara `.env` desde `.env.example`, genera un
`APP_KEY`, configura `APP_URL`, establece `APP_ENV=production` y
`APP_DEBUG=false`. Como Compose inicia MySQL 8.4, configura también estas
variables con valores seguros:

```dotenv
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=minimarket
DB_USERNAME=minimarket
DB_PASSWORD=<contraseña-segura>
```

Para correo real con Resend vía SMTP, configura también:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=<api-key-de-resend>
MAIL_FROM_ADDRESS=no-reply@tu-dominio-verificado.com
MAIL_FROM_NAME="Minimarket"
QUEUE_CONNECTION=database
```

El servicio `queue` del Compose ejecuta `php artisan queue:work` y procesa los
correos de verificación y recuperación en segundo plano. No publiques la API key.

Usa los mismos valores de base de datos en el entorno de Compose: MySQL recibe
`DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`; la aplicación los lee desde
`.env`. No publiques `.env` ni incluyas secretos en el repositorio.

En Dokploy, conecta el servicio a la red `dokploy-network` y ejecuta el
despliegue mediante Compose. Para revisar los servicios:

```powershell
docker compose config --quiet
docker compose up -d --build
docker compose logs -f app queue
```

Al iniciar `app`, la imagen ejecuta las automatizaciones configuradas en el
Compose: migraciones, enlace de almacenamiento y caché de configuración. El
servicio `queue` espera a que `app` esté saludable y no ejecuta esas
automatizaciones. Los volúmenes `mysql_data` y `laravel_storage` conservan la
base de datos y los archivos subidos entre recreaciones de contenedores.

## Cuentas locales de demostración

En una base de datos recién sembrada, las cuentas de demostración usan `password` como contraseña:

| Rol                              | Correo                                  |
| -------------------------------- | --------------------------------------- |
| Superadministrador de plataforma | `superadmin@minimarket.test`            |
| Admin San José                   | `admin.sanjose@minimarket.test`         |
| Cajero 1 San José                | `cajero1.sanjose@minimarket.test`       |
| Cajero 2 San José                | `cajero2.sanjose@minimarket.test`       |
| Admin Bodega Central             | `admin.bodegacentral@minimarket.test`   |
| Cajero 1 Bodega Central          | `cajero1.bodegacentral@minimarket.test` |
| Cajero 2 Bodega Central          | `cajero2.bodegacentral@minimarket.test` |

Estas credenciales son solo para desarrollo local; no las uses en producción.

## Módulos implementados

- Administración de tiendas y usuarios con permisos por rol.
- Categorías, productos, proveedores, compras e inventario/kardex.
- Punto de venta, ventas, caja y devoluciones.
- Clientes asociados a ventas, consulta de DNI/RUC y emisión electrónica con Nubefact cuando se configura.
- Verificación obligatoria de correo y recuperación de contraseña con notificaciones en cola.
- Impresión profesional A4 del detalle de venta; el logo puede configurarse en la tienda o colocarse como respaldo en `public/img/logo.png`.
- Dashboard y reportes con exportación CSV, Excel y PDF.

Consulta la [guía funcional](GUIA_LOGICA_SISTEMA.md) para reglas de negocio y permisos.

## Comprobaciones disponibles

```powershell
php artisan test
composer run lint:check
npm run check
npm run types:check
npm run build
```

`phpunit.xml` configura las pruebas para MySQL y la base `minimarket_testing`; prepara una base de pruebas aislada antes de ejecutar `php artisan test`. No apuntes las pruebas a una base de producción. El proyecto no define un script `npm run test` ni incluye un runner de pruebas frontend.

`npm run check` verifica el código; `npm run check:fix` aplica correcciones. Para PHP, `composer run lint:check` verifica formato y `composer run lint` lo corrige.

## Comandos útiles

```powershell
php artisan route:list
php artisan optimize:clear
php artisan pulse:check --once
php artisan pulse:restart
npm run types:check
```

> `php artisan migrate:fresh --seed` elimina todas las tablas de la base configurada y las vuelve a crear. Úsalo solo cuando quieras borrar los datos locales.

## Más documentación

Abre el [índice de documentación](README.md) para encontrar guías de configuración, operación, arquitectura, contribución e imágenes.
