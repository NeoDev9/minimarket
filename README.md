# SaaS Minimarket

Aplicación multi-tienda para administrar minimarkets en Perú. Incluye catálogo,
compras, punto de venta, caja, inventario, devoluciones, reportes y conexiones
opcionales con Nubefact y apisperu.

Incluye verificación obligatoria de correo para las rutas operativas, notificaciones
de verificación y recuperación procesadas por cola, y comprobantes de venta
imprimibles en formato A4 con datos y logo de la tienda.

## Tecnologías

- Laravel 13 y PHP 8.3+ dentro de la serie compatible con `^8.3` (`composer.json`).
- Inertia 3, Vue 3.5 y TypeScript.
- Tailwind CSS 4 y Vite Plus.
- SQLite como base de datos predeterminada; la configuración también admite MySQL.
- Laravel Pulse para observabilidad interna de aplicación y servidor.
- Pest 5 para pruebas del backend.

## Empezar

Consulta [Inicio rápido](docs/QUICK_START.md) para instalar dependencias, preparar el
entorno local e iniciar la aplicación. La configuración de servicios externos y
almacenamiento está en [Configuración](docs/CONFIGURACION.md).

El panel de monitoreo está en `/pulse` y solo puede abrirlo un
superadministrador. La ruta pública `/up` se conserva para que un servicio
externo compruebe la disponibilidad.

## Documentación

El [índice de documentación](docs/README.md) organiza las guías por tarea:
inicio, configuración, operación, arquitectura y contribución.
