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

La configuración del archivo `.env` está descrita en [Configuración](docs/CONFIGURACION.md).
El seeder carga tiendas, usuarios y datos de demostración.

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

## Cuentas locales de demostración

En una base de datos recién sembrada, las cuentas de demostración usan `password` como contraseña:

| Rol                               | Correo                       |
| --------------------------------- | ---------------------------- |
| Superadministrador de plataforma  | `superadmin@minimarket.test` |
| Administrador de tienda           | `admin@minimarket.test`      |
| Cajero                            | `cajero@minimarket.test`     |
| Administrador de tienda demo      | `demo@example.com`           |
| Administrador de otra tienda demo | `another@example.com`        |

Estas credenciales son solo para desarrollo local; no las uses en producción.

## Módulos implementados

- Administración de tiendas y usuarios con permisos por rol.
- Categorías, productos, proveedores, compras e inventario/kardex.
- Punto de venta, ventas, caja y devoluciones.
- Clientes asociados a ventas, consulta de DNI/RUC y emisión electrónica con Nubefact cuando se configura.
- Dashboard y reportes con exportación CSV, Excel y PDF.

Consulta la [guía funcional](docs/GUIA_LOGICA_SISTEMA.md) para reglas de negocio y permisos.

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

Abre el [índice de documentación](docs/README.md) para encontrar guías de configuración, operación, arquitectura, contribución e imágenes.
