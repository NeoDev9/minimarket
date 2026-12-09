# Arquitectura actual

Este documento describe los componentes presentes en el repositorio; no presupone servicios de infraestructura ni paquetes que no estén configurados.

## Stack

| Área                         | Implementación                                                                               |
| ---------------------------- | -------------------------------------------------------------------------------------------- |
| Backend                      | PHP `^8.3`, Laravel `^13.17`, Laravel Fortify.                                               |
| Integración servidor/cliente | Inertia Laravel y Vue 3 con TypeScript.                                                      |
| Frontend                     | Tailwind CSS 4, Vite Plus, Reka UI y Lucide.                                                 |
| Persistencia                 | SQLite predeterminado en `.env.example`; `config/database.php` también define MySQL.         |
| Observabilidad               | Laravel Pulse 1.11 con almacenamiento en base de datos y retención predeterminada de 7 días. |
| Pruebas                      | Pest 5 para PHP; `phpunit.xml` apunta a MySQL y a `minimarket_testing`.                      |
| Servicios externos           | Nubefact, apisperu y almacenamiento S3 son configurables; ninguno requiere CloudFront.       |

Las versiones instaladas de dependencias PHP se pueden consultar con `composer show --direct`; las restricciones del proyecto están en `composer.json` y `package.json`.

## Módulos y permisos

Las rutas web están declaradas en `routes/web.php` y `routes/settings.php`. Las rutas de operación de tienda requieren autenticación, verificación y una tienda asociada.

| Rol          | Responsabilidades principales                                                                   |
| ------------ | ----------------------------------------------------------------------------------------------- |
| `superadmin` | Administración de tiendas de la plataforma (`manage-platform`). No opera módulos de una tienda. |
| `admin`      | Catálogo, compras, inventario, reportes, usuarios, clientes y configuración de su tienda.       |
| `cajero`     | Punto de venta, operaciones de caja y devoluciones.                                             |

Los permisos se definen como Gates en `AppServiceProvider`: `manage-catalog`, `manage-tenant`, `view-reports`, `manage-users`, `view-customers`, `manage-returns`, `operate-pos`, `operate-cash` y `viewPulse`. La página `/caja` está dentro de las rutas de tienda; abrir y cerrar caja requiere el permiso del cajero. La administración de la plataforma se limita a `/tiendas`; `/pulse` se limita a superadministradores.

## Aislamiento por tienda

Los usuarios de tienda están asociados por `tienda_id`. El trait `App\Concerns\BelongsToTenant` aplica un scope global sobre `tienda_id` cuando hay un usuario autenticado con tienda y asigna esa tienda al crear modelos compatibles. Las rutas también aplican el middleware `tenant`; las validaciones de relaciones y los permisos complementan el aislamiento.

## Flujo de solicitudes

1. `routes/web.php` aplica autenticación, verificación, middleware de tienda y Gates según la operación.
2. Los controladores en `app/Http/Controllers` preparan respuestas Inertia o ejecutan acciones.
3. Las entradas se validan en `app/Http/Requests`; la lógica de negocio reutilizable está en servicios de `app/Services`.
4. Los modelos Eloquent acceden a la base de datos.
5. Inertia entrega las páginas Vue de `resources/js/pages` y los datos requeridos.

Las rutas de tienda también ejecutan `RecordStorePulseMetrics` como middleware
terminable. Registra en Pulse solicitudes, errores 5xx y duración por
`tienda_id`, sin exportaciones de red por solicitud. El panel `/pulse` usa
Livewire, por lo que el sidebar lo abre como navegación completa y no como una
visita Inertia.

## Observabilidad y disponibilidad

Los recorders de Pulse capturan solicitudes y consultas lentas, excepciones,
colas, jobs lentos, caché y solicitudes HTTP salientes lentas. Las URLs
salientes se agrupan por host y las claves de documentos se normalizan para no
guardar DNI, tokens ni otros valores sensibles. La actividad individual por
usuario está desactivada.

`php artisan pulse:check` aporta CPU, memoria y disco a la tarjeta Servers y
debe ejecutarse como proceso persistente en cada servidor. Pulse vive dentro
de la aplicación: `/up` es el endpoint separado que un monitor externo debe
consultar para detectar una caída total.

El frontend envía formularios con Inertia; las respuestas habituales redirigen y entregan mensajes flash. El enrutamiento del servidor sigue siendo Laravel, no una API REST separada.

## Estructura relevante

```text
app/
├── Concerns/             # Traits compartidos, incluido el aislamiento por tienda
├── Http/                 # Controladores, middleware y Form Requests
├── Models/               # Tienda, Producto, Venta y entidades relacionadas
├── Notifications/        # Notificaciones de correo encoladas
├── Jobs/                 # Trabajos de emisión y operaciones diferidas
├── Policies/             # Autorización por modelo donde corresponde
└── Services/             # Caja, inventario, documentos, medios, Pulse y Nubefact
resources/js/
├── components/           # Componentes Vue reutilizables
├── composables/          # Estado y lógica reutilizable del cliente
├── layouts/              # Layouts de Inertia
├── pages/                # Páginas agrupadas por módulo
└── types/                # Tipos TypeScript compartidos
routes/                   # Rutas web y de configuración
database/                 # Migraciones, factories y seeders
tests/                    # Pruebas Feature y Unit con Pest
```

## Almacenamiento y servicios externos

`App\Services\Media\MediaService` lee `MEDIA_DISK`, cuyo valor predeterminado es `public`; también puede usarse el disco `s3` configurado en `config/filesystems.php`. `FILESYSTEM_DISK` es el disco general de Laravel y no sustituye a `MEDIA_DISK` para imágenes. Las variables de Nubefact y apisperu se agrupan en `config/nubefact.php` y `config/services.php`; consulta [Configuración del entorno](CONFIGURACION.md).

La verificación y recuperación de contraseña usan notificaciones propias que
implementan `ShouldQueue`. El servicio `queue` de Docker ejecuta el worker de
Laravel sobre la conexión `database`. La emisión de facturas y boletas permanece
síncrona para confirmar la respuesta de Nubefact durante la venta presencial;
las notas de crédito sí usan jobs en cola.

El detalle de venta expone los datos de la tienda y las URLs de logo para generar
un comprobante imprimible A4. El diseño de impresión usa filas y tablas compactas,
repite el encabezado de productos en páginas adicionales y oculta las imágenes
de productos.

## Verificación

Los scripts definidos por el proyecto son `php artisan test`, `composer run lint:check`, `npm run check`, `npm run types:check` y `npm run build`. No hay un runner frontend Vitest ni Playwright configurado. Antes de las pruebas backend, prepara la base MySQL `minimarket_testing` indicada en `phpunit.xml`.
