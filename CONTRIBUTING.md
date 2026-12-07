# Guía de contribución

Esta guía recoge el flujo de desarrollo que coincide con la estructura y los scripts del repositorio. Para preparar el entorno desde cero, sigue primero [Inicio rápido](QUICK_START.md) y [Configuración](docs/CONFIGURACION.md).

## Estructura de trabajo

- Rutas Laravel: `routes/web.php` y `routes/settings.php`.
- Validación HTTP: `app/Http/Requests`.
- Controladores: `app/Http/Controllers`.
- Lógica reutilizable: servicios de `app/Services`.
- Modelos y relaciones: `app/Models`.
- Páginas Inertia y componentes: `resources/js/pages` y `resources/js/components`.
- Pruebas backend: `tests/Feature` y `tests/Unit` con Pest.

Los nombres del dominio y las rutas son principalmente en español: por ejemplo, `Producto`, `Venta`, `/productos` y `/ventas`. Sigue la convención del módulo existente y reutiliza sus Form Requests, servicios, componentes y tipos antes de crear alternativas.

## Añadir o cambiar una funcionalidad

1. Revisa rutas, controlador, request, modelo/servicio y página Vue del módulo relacionado.
2. Para cambios de lógica o permisos, añade o actualiza una prueba Feature o Unit de Pest que cubra el caso y su fallo relevante.
3. Si la operación pertenece a una tienda, conserva la validación del `tienda_id`, los Gates y el scope `BelongsToTenant` que usa el modelo; el superadministrador no tiene una tienda asociada.
4. Usa `FormRequest` para validar datos recibidos y los Gates/policies existentes para autorización. No confíes en que la interfaz oculte una acción como control de acceso.
5. Si cambias rutas, revisa los nombres de ruta y sus usos Wayfinder en `resources/js/actions` o `resources/js/routes`.
6. Actualiza la documentación cuando cambie el comportamiento observable.

Los permisos principales están definidos en `AppServiceProvider`: el administrador gestiona catálogo, tienda, reportes, usuarios y clientes; el cajero opera POS, caja y devoluciones; el superadministrador administra tiendas de plataforma.

## Pruebas y verificaciones

`phpunit.xml` configura la suite backend con MySQL y la base `minimarket_testing`. Configura una base de pruebas aislada; no apuntes la suite a datos de producción.

```powershell
php artisan test
composer run lint:check
npm run check
npm run types:check
npm run build
```

- Para una prueba puntual, pasa su archivo a `php artisan test`, por ejemplo `php artisan test tests/Feature/ProductTest.php`.
- `composer run lint:check` verifica formato PHP; `composer run lint` aplica Pint.
- `npm run check` ejecuta la comprobación de Vite Plus; `npm run check:fix` aplica sus correcciones.
- `npm run types:check` ejecuta `vue-tsc`; `npm run build` compila los recursos.
- No existe un script `npm run test` ni una suite frontend Vitest/Playwright configurada.

## Convenciones

- En PHP, sigue el estilo Laravel existente, declara tipos de parámetros y retorno, y usa llaves en las estructuras de control.
- En Vue, sigue los componentes existentes con Composition API y `<script setup lang="ts">`; respeta los tipos en `resources/js/types`.
- Usa nombres y rutas del dominio actual; no copies ejemplos de entidades en inglés que no existen en la aplicación.
- No agregues dependencias sin aprobación.
- Mantén credenciales y secretos en `.env`, nunca en código, pruebas ni documentación pública.

## Antes de integrar cambios

- [ ] Verifiqué el acceso por rol y el aislamiento entre tiendas cuando aplica.
- [ ] Añadí o actualicé pruebas para la lógica modificada.
- [ ] Ejecuté las comprobaciones pertinentes de backend y frontend.
- [ ] Revisé las migraciones, seeders y documentación afectada.
- [ ] Confirmé que no se incluyan secretos ni datos locales.

Para el mapa completo de guías, consulta el [índice de documentación](docs/README.md).
