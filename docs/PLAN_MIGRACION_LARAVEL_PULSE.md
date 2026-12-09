# Plan ejecutable: sustitución total del monitoreo por Laravel Pulse

> Documento vivo para la IA que ejecute la migración. Este archivo es la fuente de verdad del trabajo: debe actualizarse antes y después de cada tarea, sin borrar el historial.

## Control del plan

| Campo                | Valor actual                                                         |
| -------------------- | -------------------------------------------------------------------- |
| Estado general       | En curso; migración local completada, operación externa pendiente    |
| Fase actual          | Fase 10 — verificación final y correcciones locales                  |
| Decisión aprobada    | Sustituir completamente OpenTelemetry y Prometheus por Laravel Pulse |
| Estrategia           | Instalar y validar Pulse antes de retirar el monitoreo anterior      |
| Última actualización | 2026-12-01                                                           |
| Responsable actual   | Codex                                                                |
| Bloqueos             | Falta definir despliegue final y proveedor externo para `/up`        |

### Convención de estados

- `[ ]` Pendiente.
- `[~]` En curso. Solo una tarea puede estar en curso a la vez.
- `[x]` Terminada y verificada con evidencia.
- `[!]` Bloqueada; registrar la causa y la acción requerida.
- `[-]` Descartada mediante una decisión documentada.

### Protocolo obligatorio de actualización

La IA ejecutora debe seguir este protocolo durante toda la migración:

1. Leer `AGENTS.md` y este documento completo antes de modificar archivos.
2. Comprobar si existe `.ai/rules/index.md`; si existe, leer el índice, todas las reglas que cubran los archivos en alcance y buscar palabras clave relacionadas antes de editar.
3. Actualizar `Estado general`, `Fase actual`, `Última actualización` y `Responsable actual` al comenzar una sesión.
4. Marcar una tarea como `[~]` antes de iniciarla.
5. Ejecutar la tarea y sus verificaciones específicas.
6. Marcarla `[x]` únicamente cuando cumpla su criterio de aceptación.
7. Agregar una fila al registro de progreso con los comandos y resultados relevantes.
8. Registrar decisiones nuevas en el registro de decisiones; no cambiar silenciosamente el alcance.
9. Si algo falla, marcar `[!]`, conservar el código recuperable y documentar el bloqueo. No ocultar fallos ni marcar la fase como terminada.
10. No usar `git reset --hard`, `git checkout --`, limpieza masiva ni eliminar cambios ajenos.

## Objetivo

Reemplazar totalmente la implementación actual basada en OpenTelemetry, OTLP y consultas a Prometheus por Laravel Pulse, manteniendo:

- Un panel de observabilidad protegido para el superadministrador.
- Métricas estándar de solicitudes lentas, consultas lentas, excepciones, caché, colas y solicitudes HTTP salientes.
- CPU, memoria y disco de cada servidor mediante `pulse:check`.
- Una tarjeta personalizada por tienda con solicitudes, errores 5xx y duración promedio/máxima.
- La ruta `/up` para monitoreo externo de disponibilidad.
- La operación normal del minimarket aunque Pulse no pueda guardar telemetría.

Al terminar no deben quedar código, dependencias, variables ni pruebas de OpenTelemetry o Prometheus.

## Alcance y decisiones confirmadas

### Incluido

- Instalar una versión de `laravel/pulse` compatible con Laravel 13 y PHP 8.4.
- Publicar configuración y migraciones de Pulse.
- Proteger `/pulse` con el gate `viewPulse` para `User::isSuperAdmin()`.
- Habilitar y revisar los recorders estándar útiles para esta aplicación.
- Ejecutar `pulse:check` como proceso persistente en producción.
- Crear telemetría y una tarjeta Pulse por tienda.
- Cambiar la navegación de “Monitoreo” para abrir `/pulse` mediante navegación completa, no mediante una visita Inertia.
- Retirar toda la implementación anterior solo después de validar Pulse.
- Actualizar pruebas y documentación afectadas.

### Fuera de alcance

- Prometheus, Grafana, Alertmanager, OpenTelemetry Collector y OTLP.
- Trazas distribuidas.
- Retención histórica de meses o años.
- Alertas complejas basadas en PromQL.
- Cambios generales de diseño ajenos al monitoreo.
- Corregir documentación o código preexistente no relacionado con la migración.

### Cambios funcionales aceptados

- Pulse no ofrece percentil p95 dentro de sus agregados personalizados simples. El p95 actual será reemplazado por duración promedio y máxima por tienda.
- Pulse es un panel de observabilidad, no un servicio externo de disponibilidad. `/up` deberá ser consultado por un monitor externo para generar avisos si la aplicación cae.
- El panel `/pulse` es Livewire y no una página Inertia. La transición desde la SPA debe provocar una carga completa del documento.

## Estado inicial verificado

### Plataforma

- Laravel `13.44.1`.
- PHP 8.4 según las instrucciones del proyecto.
- Inertia Laravel `3.8.0` y Vue 3.
- Pest 5.
- Pulse no está instalado.
- `.ai/rules` no existe al redactar este plan; la IA debe volver a comprobarlo antes de editar.

### Estado del árbol de trabajo

El árbol ya contiene muchos cambios locales. Los siguientes cambios pertenecen al trabajo del usuario y deben preservarse:

- Modificados: `.env.example`, `docs/ARCHITECTURE.md`, `docs/CONTRIBUTING.md`, `docs/QUICK_START.md`, `README.md`, `bootstrap/app.php`, `composer.json`, `composer.lock`, `config/services.php`, `resources/js/components/AppSidebar.vue` y `routes/web.php`, además de documentación no relacionada.
- Nuevos: `app/Http/Controllers/MonitoringController.php`, `app/Http/Middleware/RecordStoreRequestMetrics.php`, `app/Services/Monitoring/`, `resources/js/pages/Monitoring/`, `tests/Feature/MonitoringTest.php` y `tests/Feature/TenantTelemetryTest.php`.
- También hay documentos nuevos o modificados ajenos al monitoreo. No deben eliminarse ni reescribirse por esta migración.

### Implementación que será reemplazada

| Área          | Estado actual                                                    |
| ------------- | ---------------------------------------------------------------- |
| Captura       | Middleware `RecordStoreRequestMetrics` sobre las rutas de tienda |
| Exportación   | `StoreRequestMetrics` envía contadores e histogramas por OTLP    |
| Consulta      | `MonitoringMetricsService` consulta seis expresiones PromQL      |
| Interfaz      | Página Inertia `Monitoring/Index.vue` en `/monitoreo`            |
| Seguridad     | `/monitoreo` está dentro de `can:manage-platform`                |
| Dependencias  | `open-telemetry/exporter-otlp` y `open-telemetry/sdk`            |
| Configuración | Variables `MONITORING_*` y bloque `services.monitoring`          |
| Estado local  | Los endpoints OTLP y Prometheus no están configurados            |

### Línea base de calidad ya observada

- `npm run types:check`: correcto.
- `composer validate --no-check-publish`: correcto.
- Pruebas de monitoreo: 14 pruebas, 8 pasan y 6 fallan. Las seis fallan porque `Http::preventStrayRequests()` intercepta la solicitud SSR de Inertia.
- PHPStan reporta cuatro errores en `MonitoringMetricsService.php`.
- El formateador reporta problemas en `resources/js/pages/Monitoring/Index.vue`.

Estos fallos pertenecen al sistema que será retirado. No se deben “arreglar” si el archivo correspondiente será eliminado en la misma migración, salvo que bloqueen la validación de Pulse o de la suite completa.

## Arquitectura objetivo

```text
Solicitudes, consultas, jobs, excepciones y caché
                         │
                         ▼
              Recorders estándar de Pulse
                         │
                         ├─────────────┐
                         ▼             ▼
              Tablas de Pulse   Tarjeta por tienda
                         │             ▲
                         ▼             │
                  Panel /pulse   Pulse::record(...)

Servidor ── php artisan pulse:check ──► CPU / RAM / disco

Monitor externo ── GET /up ──► aviso de disponibilidad
```

## Fases de ejecución

## Fase 0 — Proteger y confirmar la línea base

### Tareas

- [x] Leer `AGENTS.md`, este plan y las skills aplicables antes de actuar.
- [x] Comprobar nuevamente `.ai/rules` y aplicar todas las reglas que existan.
- [x] Capturar `git status`, el diff de los archivos de monitoreo y la lista de archivos nuevos.
- [x] Confirmar versiones de Laravel, PHP, base de datos y dependencias directas.
- [x] Confirmar que `laravel/pulse` no está instalado.
- [x] Identificar los cambios ajenos al monitoreo y excluirlos expresamente del alcance.
- [x] Registrar la línea base de pruebas sin modificar todavía el sistema anterior.

### Comandos orientativos

```powershell
rtk git status --short
rtk git diff -- .env.example bootstrap/app.php composer.json config/services.php routes/web.php resources/js/components/AppSidebar.vue
rtk composer show --direct
rtk composer show laravel/framework
rtk composer show laravel/pulse
rtk php artisan route:list --path=monitoreo
rtk php artisan route:list --path=up
```

El fallo esperado de `composer show laravel/pulse` confirma que aún no está instalado.

### Criterio de aceptación

- La IA puede enumerar exactamente qué cambios son del monitoreo y cuáles son ajenos.
- No se perdió ni revirtió ningún cambio existente.
- El registro de progreso contiene la línea base real obtenida en esa sesión.

## Fase 1 — Instalar Pulse sin retirar el sistema anterior

### Tareas

- [x] Buscar documentación con Laravel Boost para la versión instalada antes de usar APIs de Pulse.
- [x] Instalar `laravel/pulse` sin fijar una versión arbitraria; dejar que Composer resuelva una versión compatible y después documentarla.
- [x] Publicar configuración y migraciones de Pulse.
- [x] Revisar el diff generado antes de modificar la configuración publicada.
- [x] Confirmar que las migraciones usan una base compatible: MySQL, MariaDB o PostgreSQL.
- [x] Ejecutar las migraciones solo en la base local/de pruebas. No migrar producción como parte de esta fase.
- [x] Confirmar la ruta, nombre y middleware reales de `/pulse` mediante `route:list`.
- [x] Mantener temporalmente `/monitoreo` y toda la exportación OTLP durante la validación.

### Comandos orientativos

```powershell
rtk composer require laravel/pulse --no-interaction
rtk composer show laravel/pulse
rtk php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider" --no-interaction
rtk git status --short
rtk git diff -- config database composer.json composer.lock
rtk php artisan migrate:status
rtk php artisan migrate --no-interaction
rtk php artisan route:list --path=pulse
```

### Reglas

- No publicar archivos adicionales “por si acaso”. Publicar el dashboard solo cuando se implemente la tarjeta personalizada.
- No ejecutar `migrate:fresh`, `db:wipe` ni operaciones destructivas.
- Si Composer cambia paquetes no relacionados de forma inesperada, detenerse y documentarlo antes de continuar.

### Criterio de aceptación

- `laravel/pulse` aparece como dependencia directa con versión documentada.
- Las migraciones de Pulse están aplicadas en el entorno local/de pruebas.
- `/pulse` está registrado y carga sin error en local.
- `/monitoreo` todavía funciona como respaldo temporal.

## Fase 2 — Seguridad y acceso al panel

### Tareas

- [x] Definir el gate `viewPulse` en `AppServiceProvider::boot()` siguiendo el patrón de los gates existentes.
- [x] Autorizar únicamente usuarios para los que `User::isSuperAdmin()` sea verdadero.
- [x] Confirmar que el panel no queda público por depender solo del entorno `local`.
- [x] Crear una prueba feature dedicada, previsiblemente `tests/Feature/PulseMonitoringTest.php`.
- [x] Probar un superadministrador autorizado.
- [x] Probar usuario invitado.
- [x] Probar administrador de tienda y cajero no autorizados mediante dataset.
- [x] No probar internamente el gate de Pulse; probar el comportamiento HTTP observable de `/pulse`.

### Comportamiento esperado

| Actor                          | Resultado esperado                                               |
| ------------------------------ | ---------------------------------------------------------------- |
| Superadministrador autenticado | `200` en `/pulse`                                                |
| Invitado                       | Redirección al login o respuesta definida por el middleware real |
| Administrador de tienda        | `403`                                                            |
| Cajero                         | `403`                                                            |

### Criterio de aceptación

- La matriz de acceso pasa mediante pruebas.
- Ningún secreto ni dato de configuración aparece en la respuesta del panel.
- El gate reutiliza `isSuperAdmin()`; no duplica comparaciones de roles.

## Fase 3 — Configurar recorders estándar y consumo

### Tareas

- [x] Revisar `config/pulse.php` publicado y habilitar solo recorders útiles.
- [x] Mantener: solicitudes lentas, consultas lentas, excepciones, colas, jobs lentos, caché y solicitudes HTTP salientes lentas, salvo incompatibilidad demostrada.
- [x] Excluir las rutas internas de Pulse y health checks de las métricas cuando la configuración publicada lo permita.
- [x] Revisar umbrales reales después de observar la aplicación; no copiar valores arbitrarios sin registrarlos.
- [x] Mantener `sample_rate=1` inicialmente para validar. Reducirlo solo si las mediciones muestran carga significativa.
- [x] Confirmar la limpieza automática de entradas y la ventana del dashboard.
- [x] Usar la base principal inicialmente. Añadir una conexión dedicada solo si hay evidencia de impacto.
- [x] Permitir explícitamente las clases de datos que las tarjetas de Pulse guardan en el caché de base de datos, sin habilitar la deserialización arbitraria.
- [x] Agregar a `.env.example` únicamente variables realmente usadas por el `config/pulse.php` instalado.
- [x] No incluir secretos ni datos sensibles en eventos personalizados.

### Valores iniciales propuestos

Estos valores son una propuesta y deben ajustarse al formato real de la versión instalada:

- Solicitud lenta: 1,000 ms.
- Consulta lenta: 1,000 ms.
- Job lento: 1,000 ms, con excepción específica si existen jobs legítimamente largos.
- Solicitud HTTP saliente lenta: 1,000 ms.
- Muestreo inicial: 100 % durante validación.

### Criterio de aceptación

- Al generar tráfico real de prueba aparecen solicitudes y excepciones controladas en Pulse.
- No se registran contraseñas, tokens, documentos personales ni cuerpos completos de solicitudes.
- El volumen de tablas Pulse permanece razonable después de una sesión de uso local.

## Fase 4 — Métricas personalizadas por tienda

Esta fase conserva la parte útil del panel actual sin volver a introducir Prometheus.

### Diseño de datos

Usar únicamente `tienda_id` como clave de agregación. No usar `user_id`, producto, URL completa ni parámetros de ruta como clave para evitar cardinalidad innecesaria.

| Tipo Pulse propuesto        | Clave       | Valor          | Agregados    |
| --------------------------- | ----------- | -------------- | ------------ |
| `store_request`             | `tienda_id` | `1`            | `count`      |
| `store_server_error`        | `tienda_id` | `1`            | `count`      |
| `store_request_duration_ms` | `tienda_id` | duración en ms | `avg`, `max` |

### Tareas de captura

- [x] Buscar en la documentación exacta de Pulse las APIs de registros personalizados para la versión instalada.
- [x] Sustituir el middleware OTLP por una integración Pulse mínima que registre después de conocer el estado final de la respuesta.
- [x] Mantener el middleware solo en rutas con tenant, como en el comportamiento actual.
- [x] Obtener `tienda_id` del usuario autenticado y descartar valores inválidos.
- [x] Registrar solicitudes totales y duración.
- [x] Registrar errores solamente para estados `>= 500`.
- [x] Asegurar que una excepción de Pulse nunca cambie la respuesta de negocio. Pulse normalmente falla silenciosamente; no duplicar manejo innecesario.
- [x] No llamar a `forceFlush()` ni realizar red por solicitud.
- [x] Usar nombres constantes para los tipos Pulse si se repiten en capturador, tarjeta y pruebas.

### Tareas de tarjeta personalizada

- [x] Publicar el dashboard de Pulse con la etiqueta confirmada por la versión instalada.
- [x] Crear una tarjeta Livewire de Pulse siguiendo la documentación oficial y las convenciones generadas.
- [x] Obtener `count`, `avg` y `max` mediante los métodos públicos de agregación de Pulse.
- [x] Resolver nombres de tiendas en una sola consulta; evitar una consulta por fila.
- [x] Mostrar por tienda: solicitudes, errores 5xx, tasa de error calculada, duración promedio y duración máxima.
- [x] Mostrar claramente “sin datos” para tiendas registradas sin actividad.
- [x] No intentar reconstruir p95 con promedios ni presentarlo con un nombre incorrecto.
- [x] Mantener la tarjeta en español si el resto del panel personalizado está en español.
- [x] Evitar CSS adicional si los componentes de Pulse son suficientes.

### Pruebas

- [x] Una solicitud de la tienda A no incrementa la tienda B.
- [x] Una respuesta 2xx incrementa solicitudes y duración, pero no errores.
- [x] Una respuesta 5xx incrementa solicitudes y errores.
- [x] Una solicitud del superadministrador sin tienda no genera métrica de tienda.
- [x] La tarjeta resuelve nombres y valores sin exponer datos de otra naturaleza.
- [x] Las pruebas aíslan el almacenamiento de Pulse usando la API pública de registros y agregados.

### Criterio de aceptación

- Después de actividad de dos tiendas, la tarjeta muestra datos separados y correctos.
- La tasa de error no divide entre cero.
- No existe ninguna llamada HTTP/OTLP por solicitud.
- Las pruebas de telemetría por tienda pasan de forma aislada.

## Fase 5 — Métricas de servidor con `pulse:check`

### Tareas

- [!] Ejecutar localmente `pulse:check` y confirmar CPU, memoria y disco en la tarjeta Servers. Disco confirmado; Windows no tiene `wmic` y Pulse 1.11 registró CPU/memoria en cero.
- [x] Definir un nombre estable del servidor mediante `PULSE_SERVER_NAME` en `.env.example`.
- [x] Documentar el comando persistente para producción.
- [!] Configurar el administrador de procesos correspondiente al entorno de despliegue: falta conocer si será Supervisor, Laravel Cloud u otro.
- [x] Configurar el procedimiento de reinicio durante despliegues mediante el comando oficial `pulse:restart`.
- [x] Verificar que el caché configurado permite señales de reinicio mediante `PULSE_CACHE_DRIVER=database`.
- [x] No mantener un proceso `pulse:check` manual como solución de producción.

### Comandos orientativos

```powershell
rtk php artisan pulse:check
rtk php artisan pulse:restart
```

`pulse:check` es un proceso de larga duración. Durante una ejecución automatizada debe iniciarse con un mecanismo controlable y fuera del repositorio; no crear perfiles, logs ni temporales dentro del proyecto.

### Criterio de aceptación

- La tarjeta Servers recibe datos reales.
- Existe una configuración de proceso persistente documentada para el entorno final.
- El proceso se reinicia de forma controlada durante despliegues.

## Fase 6 — Integrar la navegación Inertia con Pulse

El componente `NavMain.vue` usa `<Link>` de Inertia para todos los ítems. Pulse devuelve una página Livewire, por lo que `/pulse` debe abrirse mediante navegación completa.

### Tareas

- [x] Extender `NavItem` con la propiedad `fullPage`, opcional y `false` por defecto.
- [x] En `NavMain.vue`, renderizar un `<a>` normal para el ítem Pulse y conservar `<Link>` para rutas Inertia.
- [x] Cambiar el ítem “Monitoreo” de `AppSidebar.vue` para apuntar a `/pulse` usando la propiedad anterior.
- [x] No utilizar el helper Wayfinder de `/monitoreo`, porque esa ruta fue retirada.
- [x] Confirmar teclado, tooltip, estado activo y semántica del enlace mediante el `<a>` nativo y la infraestructura existente.
- [x] Ejecutar comprobación de tipos del frontend.

### Criterio de aceptación

- Al hacer clic en “Monitoreo” se abre `/pulse` sin respuesta Inertia inválida ni modal de error.
- El resto de la navegación sigue usando Inertia.
- `npm run types:check` y el chequeo de formato pasan para los archivos modificados.

## Fase 7 — Retirar completamente OpenTelemetry y Prometheus

Esta fase solo comienza cuando las fases 2 a 6 están verificadas.

### Archivos que deben eliminarse

- [x] `app/Http/Controllers/MonitoringController.php`.
- [x] `app/Services/Monitoring/MonitoringMetricsService.php`.
- [x] `app/Services/Monitoring/StoreRequestMetrics.php`.
- [x] `resources/js/pages/Monitoring/Index.vue`.
- [x] `tests/Feature/MonitoringTest.php`.
- [x] `tests/Feature/TenantTelemetryTest.php`; sus contratos están cubiertos por las pruebas Pulse.

El middleware anterior puede eliminarse o reemplazarse por el capturador Pulse creado en la fase 4. No deben coexistir dos middlewares que registren lo mismo.

### Referencias que deben retirarse

- [x] Importación y ruta `MonitoringController` en `routes/web.php`.
- [x] Alias `store.metrics` antiguo e importación OTLP en `bootstrap/app.php`.
- [x] Importación Wayfinder `@/routes/monitoreo` en `AppSidebar.vue`.
- [x] Bloque `services.monitoring` en `config/services.php`.
- [x] Variables `MONITORING_*` en `.env.example`.
- [x] Dependencias `open-telemetry/exporter-otlp` y `open-telemetry/sdk`.
- [x] Entradas `tbachert/spi` y `php-http/discovery` en `allow-plugins`, ya sin dependencias.
- [x] Cualquier mención activa en documentación del proyecto; este plan conserva el historial.

### Comandos orientativos

```powershell
rtk composer remove open-telemetry/exporter-otlp open-telemetry/sdk --no-interaction
rtk proxy rg -n -i "open-telemetry|opentelemetry|otlp|prometheus|MONITORING_|MonitoringController|StoreRequestMetrics|store.metrics|/monitoreo" . -g "!vendor/**" -g "!node_modules/**" -g "!.git/**" -g "!storage/**"
rtk composer show --direct
rtk php artisan route:list --path=monitoreo
```

La búsqueda final puede devolver este documento mientras conserva el historial. No debe devolver código o configuración activa del sistema anterior.

### Criterio de aceptación

- No existen rutas, clases, dependencias ni variables activas del monitoreo anterior.
- `/monitoreo` ya no está registrado.
- `/pulse` es el único panel interno de monitoreo.
- Composer instala correctamente desde el lockfile resultante.

## Fase 8 — Disponibilidad externa y operación

Pulse vive dentro de la aplicación; no puede avisar si toda la aplicación o el servidor dejan de responder.

### Tareas

- [x] Conservar la ruta Laravel `/up`.
- [x] Mantener `/up` como liveness simple; Pulse y sus tablas no deben impedir la respuesta de salud.
- [ ] Si se amplía, usar el evento oficial `DiagnosingHealth` y fallar cuando una dependencia crítica no responda.
- [!] Elegir un monitor externo de disponibilidad y registrar la decisión. Falta autorización y proveedor del usuario.
- [ ] Configurar frecuencia, canal de aviso y responsables fuera del código cuando el usuario elija proveedor.
- [x] Documentar cómo comprobar manualmente `/up` y `/pulse` después de cada despliegue.

### Criterio de aceptación

- `/up` responde correctamente en producción.
- Existe un mecanismo externo que genera un aviso cuando `/up` no responde.
- El runbook indica quién recibe el aviso y qué revisar primero.

## Fase 9 — Documentación final

### Archivos a revisar

- [x] `.env.example`.
- [x] `README.md`.
- [x] `docs/QUICK_START.md`.
- [x] `docs/ARCHITECTURE.md`.
- [x] `docs/CONFIGURACION.md`.
- [x] Cualquier documento encontrado por la búsqueda de OpenTelemetry/Prometheus.

### Contenido mínimo

- Cómo acceder a `/pulse` y quién está autorizado.
- Qué captura cada recorder habilitado.
- Cómo ejecutar y supervisar `pulse:check`.
- Variables Pulse efectivamente usadas.
- Base de datos usada por Pulse y política de retención/muestreo.
- Diferencia entre `/pulse` y `/up`.
- Procedimiento de validación posterior a despliegue.
- Cómo desactivar temporalmente Pulse sin romper la aplicación, usando la configuración real de la versión instalada.

### Criterio de aceptación

- La documentación describe únicamente la arquitectura final.
- No contiene credenciales ni ejemplos que parezcan secretos reales.
- Un nuevo operador puede iniciar Pulse y verificarlo sin consultar el código.

## Fase 10 — Verificación final y cierre

### Verificaciones focalizadas

```powershell
rtk php artisan test --compact tests\Feature\PulseMonitoringTest.php
rtk php artisan route:list --path=pulse
rtk php artisan route:list --path=up
rtk php artisan migrate:status
rtk composer validate --no-check-publish
```

### Calidad del backend

```powershell
rtk php vendor\bin\pint --dirty --format agent
rtk php vendor\bin\phpstan analyse --no-progress
```

### Calidad del frontend

```powershell
rtk npm run types:check
rtk npm run check
```

Si el chequeo global de formato falla por archivos ajenos previamente modificados, ejecutar el chequeo focalizado sobre los archivos tocados y registrar por separado los fallos preexistentes. No reformatear masivamente archivos ajenos.

### Suite completa

```powershell
rtk php artisan test --compact
```

### Comprobación manual mínima

1. Iniciar la aplicación y los procesos requeridos.
2. Autenticarse como superadministrador.
3. Abrir “Monitoreo” desde el sidebar y comprobar que carga `/pulse` con navegación completa.
4. Confirmar que administrador y cajero reciben acceso denegado.
5. Generar actividad en dos tiendas diferentes.
6. Confirmar separación de solicitudes, errores y duración por tienda.
7. Confirmar CPU, memoria y disco después de ejecutar `pulse:check`.
8. Confirmar solicitudes lentas, consultas lentas, colas y excepciones en sus tarjetas.
9. Comprobar `/up` sin autenticación desde el monitor autorizado.
10. Revisar logs recientes para detectar excepciones nuevas.

### Definición de terminado

La migración solo puede marcarse terminada cuando se cumplan todos estos puntos:

- [x] Pulse está instalado, migrado y configurado.
- [x] `/pulse` está protegido exclusivamente para superadministradores.
- [~] Los recorders estándar seleccionados muestran datos reales; solicitudes y disco están verificados, CPU/RAM esperan el servidor final.
- [x] La tarjeta por tienda muestra datos separados correctamente.
- [!] `pulse:check` tiene supervisión persistente en producción; falta conocer el entorno de despliegue.
- [!] `/up` permanece operativo, pero falta elegir y configurar el monitor externo.
- [x] La navegación desde Inertia funciona mediante carga completa.
- [x] No quedan dependencias, variables, rutas ni clases OpenTelemetry/Prometheus.
- [x] Las pruebas focalizadas y la suite completa pasan; los fallos preexistentes están documentados y no fueron introducidos por esta migración.
- [x] Pint, PHPStan, TypeScript y los chequeos de formato pasan para los archivos modificados.
- [x] La documentación final coincide con la arquitectura implementada localmente.
- [ ] Este documento contiene el registro completo y su estado es `Terminado`.

## Estrategia de reversión

1. No eliminar la implementación anterior hasta haber validado Pulse con datos reales.
2. Antes de la fase 7, una reversión consiste en deshabilitar Pulse y volver a usar `/monitoreo`.
3. Después de la fase 7, revertir mediante cambios explícitos de Git o un commit de reversión; nunca con `reset --hard` sobre un árbol con cambios del usuario.
4. No eliminar las tablas Pulse automáticamente durante una reversión. Conservarlas hasta confirmar que sus datos ya no son necesarios.
5. Si `pulse:check` causa problemas, detener solo ese proceso; el resto de Pulse debe seguir capturando eventos de aplicación.

## Riesgos y mitigaciones

| Riesgo                              | Mitigación                                                        |
| ----------------------------------- | ----------------------------------------------------------------- |
| Pérdida de cambios locales          | Inventario y diff antes de editar; no usar comandos destructivos  |
| Panel expuesto                      | Gate `viewPulse` y pruebas por rol                                |
| Crecimiento de tablas               | Trimming, muestreo medido y posible base dedicada                 |
| Cardinalidad por tienda             | Clave exclusiva `tienda_id`; no usuario/producto/URL              |
| Enlace Inertia inválido             | Enlace `<a>` de carga completa para `/pulse`                      |
| Pérdida del p95                     | Reemplazo explícito por promedio y máximo                         |
| Sin alertas al caer el servidor     | Monitor externo de `/up`                                          |
| Dependencia de `pulse:check` manual | Supervisor o servicio administrado                                |
| Doble conteo durante transición     | Validar convivencia y retirar middleware OTLP antes de producción |
| Fallos Pulse afectando ventas       | Usar comportamiento fail-open oficial y probar la ruta de negocio |

## Registro de decisiones

| ID    | Fecha      | Decisión                                                               | Motivo                                                                   | Estado                                            |
| ----- | ---------- | ---------------------------------------------------------------------- | ------------------------------------------------------------------------ | ------------------------------------------------- |
| D-001 | 2026-12-01 | Sustituir totalmente OpenTelemetry/Prometheus por Pulse                | Menos infraestructura y mantenimiento para el estado actual del proyecto | Confirmada por el usuario                         |
| D-002 | 2026-12-01 | Mantener una fase de convivencia antes de eliminar el sistema anterior | Permite validar Pulse sin perder observabilidad recuperable              | Aprobada como estrategia del plan                 |
| D-003 | 2026-12-01 | Reemplazar p95 por duración promedio y máxima                          | Pulse agrega `avg` y `max`, pero no p95 simple                           | Asumida; cambiar solo con aprobación del usuario  |
| D-004 | 2026-12-01 | Mantener `/up` y añadir monitoreo externo                              | Pulse no puede avisar cuando la aplicación completa está caída           | Pendiente elegir proveedor                        |
| D-005 | 2026-12-01 | Mantener `/up` como liveness simple                                    | La salud de Pulse no debe hacer caer el endpoint de disponibilidad       | Confirmada en la implementación                   |
| D-006 | 2026-12-01 | Desactivar actividad por usuario y agrupar salidas por host            | Evita almacenar nombres, correos, DNI y tokens en Pulse                  | Confirmada en configuración y pruebas             |
| D-007 | 2026-12-01 | Autorizar solo `Collection`, `CarbonImmutable` y `stdClass` en caché   | Pulse serializa esas clases; Laravel 13 las bloquea por defecto          | Confirmada en configuración y prueba de regresión |

## Bloqueos y preguntas abiertas

| ID    | Pregunta o bloqueo                                                                                           | Responsable          | Estado                              |
| ----- | ------------------------------------------------------------------------------------------------------------ | -------------------- | ----------------------------------- |
| B-001 | ¿Cuál es el entorno final de despliegue para configurar `pulse:check`: Laravel Cloud, VPS/Supervisor u otro? | Usuario/IA ejecutora | Pendiente antes de la fase 5        |
| B-002 | ¿Qué servicio externo vigilará `/up` y por qué canal avisará?                                                | Usuario              | Pendiente antes de cerrar la fase 8 |

## Registro de progreso

Agregar filas; no reemplazar las anteriores.

| Fecha y hora | Responsable | Fase/tarea                                                | Estado                 | Evidencia y resultado                                                                                                                                                                                                                                                                                                                                                                         |
| ------------ | ----------- | --------------------------------------------------------- | ---------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 2026-12-01   | Codex       | Redacción del plan desde el estado actual                 | Completado             | Pulse ausente; árbol con implementación OpenTelemetry/Prometheus local; migración total confirmada por el usuario                                                                                                                                                                                                                                                                             |
| 2026-12-01   | Junie       | Fase 0 — proteger y confirmar la línea base               | En curso               | Inicio de ejecución; `git status` confirma cambios locales preexistentes que deben conservarse; falta completar inventario y verificar versiones/pruebas.                                                                                                                                                                                                                                     |
| 2026-12-01   | Junie       | Fase 0 — proteger y confirmar la línea base               | Completado             | `git status` y diff inventariados; Laravel 13.44.1, PHP 8.4.20, MySQL; `laravel/pulse` no instalado; rutas `/monitoreo` y `/up` presentes; pruebas del monitoreo: 8 pasan y 6 fallan por SSR Inertia intentando `http://[::1]:5173/__inertia_ssr`. Se preservan los cambios existentes.                                                                                                       |
| 2026-12-01   | Junie       | Fase 1 — documentación versionada de Pulse                | Completado             | Laravel Boost docs para Laravel 13 confirman instalación, soporte MySQL, gate `viewPulse`, `Pulse::record()`/agregados y uso persistente de `pulse:check` con `pulse:restart`.                                                                                                                                                                                                                |
| 2026-12-01   | Junie       | Fase 1 — instalar Pulse sin retirar el sistema anterior   | Completado             | `composer require laravel/pulse --no-interaction` instaló v1.11.0 compatible con Laravel 13/PHP 8.4; añadió Pulse y tres dependencias requeridas (4 instalaciones, cero actualizaciones y eliminaciones); se conservó el sistema OTLP.                                                                                                                                                        |
| 2026-12-01   | Junie       | Fase 1 — publicar configuración y migraciones Pulse       | Completado             | Se publicaron `config/pulse.php` y `2026_12_01_205403_create_pulse_tables.php`; configuración y esquema revisados, compatibles con MySQL; la vista adicional publicada por el proveedor se retiró porque no corresponde hasta la fase de tarjeta. `migrate:status` confirma la migración pendiente y las anteriores aplicadas en `local`.                                                     |
| 2026-12-01   | Junie       | Fase 1 — aplicar migración Pulse en local                 | Completado             | `php artisan migrate --no-interaction` aplicó únicamente `2026_12_01_205403_create_pulse_tables`; `migrate:status` confirma batch 2.                                                                                                                                                                                                                                                          |
| 2026-12-01   | Junie       | Fase 1 — confirmar ruta y conservar monitoreo anterior    | Completado             | `/pulse` está registrado como ruta `pulse` con middleware Sentinel, web y `Laravel\Pulse\Http\Middleware\Authorize`; `curl` local devolvió HTTP 200. `/monitoreo` sigue registrado y `bootstrap/app.php`, `.env.example` y dependencias OTLP permanecen intactos.                                                                                                                             |
| 2026-12-01   | Junie       | Fase 2 — restringir el acceso a Pulse                     | Completado             | La prueba previa evidenció superadmin `403` y visitante local `200`. Se definió `viewPulse` con `?User` y `isSuperAdmin()`; `PulseMonitoringTest.php` pasa 4 pruebas/5 aserciones: superadmin 200, invitado local/admin/cajero 403 y sin secreto en respuesta. Pint y `git diff --check` pasaron.                                                                                             |
| 2026-12-01   | Junie       | Fase 3 — revisar `config/pulse.php` y los recorders       | Completado             | Se revisaron todos los recorders y documentación Pulse: la tarjeta de usuarios muestra nombre/email/Gravatar por defecto; `UserRequests`/`UserJobs` guardan user id; `SlowOutgoingRequests` persiste URL completa y el servicio RENIEC envía DNI en path y token en query; cache usa `documento:md5(path)`. `SlowRequests` usa URI estable de ruta. Requiere anonimizar/bloquear estos datos. |
| 2026-12-01   | Junie       | Fase 3 — mantener recorders y proteger datos              | En curso               | Conservar métricas agregadas necesarias, ocultar datos personales, agrupar URLs por host y normalizar claves de caché derivadas de documentos.                                                                                                                                                                                                                                                |
| 2026-12-01   | Codex       | Continuación de la migración total a Pulse                | En curso               | Se retoma desde la fase 3; se preservan todos los cambios locales y se continuará hasta retirar OpenTelemetry/Prometheus después de validar Pulse.                                                                                                                                                                                                                                            |
| 2026-12-01   | Codex       | Fases 3 y 4 — configuración, captura y tarjeta por tienda | Completado             | Recorders protegidos contra datos sensibles; middleware `store.pulse`; tarjeta Livewire en español; 10 pruebas Pulse y 27 aserciones pasan.                                                                                                                                                                                                                                                   |
| 2026-12-01   | Codex       | Fase 5 — `pulse:check` local                              | Bloqueado parcialmente | `pulse:check --once` escribió disco real; Pulse 1.11 intenta usar `wmic`, ausente en Windows, por lo que CPU y RAM quedaron en cero. El proceso persistente quedó documentado para producción.                                                                                                                                                                                                |
| 2026-12-01   | Codex       | Fases 6 y 7 — navegación y retiro del sistema anterior    | Completado             | Sidebar abre `/pulse` con `<a>`; TypeScript pasa; ruta `/monitoreo` ausente; Composer retiró 10 paquetes OTLP y la búsqueda no encuentra referencias activas antiguas.                                                                                                                                                                                                                        |
| 2026-12-01   | Codex       | Fases 8 y 9 — disponibilidad y documentación              | En curso               | `/up` se conserva como liveness; documentación de Pulse, retención, privacidad, `pulse:check` y despliegue actualizada. Falta elegir monitor externo y entorno final.                                                                                                                                                                                                                         |
| 2026-12-01   | Codex       | Fase 10 — verificación final local                        | Completado             | Suite completa: 244 pruebas y 1,098 aserciones pasan; Pulse: 10 pruebas/27 aserciones; Pint, TypeScript, Composer y formato focalizado pasan. PHPStan no reporta errores en Pulse y conserva un único error previo en `ReturnController.php:153`; el chequeo global frontend solo señala cuatro documentos ajenos previamente modificados.                                                    |

| 2026-12-01 | Codex | Fase 10 — revalidación de liveness | Completado | Se añadió una prueba explícita de `/up`; la suite focalizada de Pulse pasa 11 pruebas y 28 aserciones. La suite completa anterior ya pasaba 244 pruebas y 1,098 aserciones; después solo cambiaron esta prueba y el plan. |
| 2026-12-01 | Codex | Fase 10 — corregir caché de consultas de Pulse | Completado | Se reprodujo el error de `__PHP_Incomplete_Class` con el caché `database`; Laravel 13 tenía `cache.serializable_classes=false`. Se añadió una lista mínima de clases permitidas y una prueba que renderiza dos veces la tarjeta `SlowRequests`. Pulse pasa 12 pruebas y 30 aserciones; la suite completa pasa 246 pruebas y 1,101 aserciones. También se detuvieron tres procesos Laravel antiguos duplicados, conservando el entorno `composer run dev` activo. |

## Plantilla para la siguiente actualización

Copiar una fila al registro de progreso y completar:

```text
Fecha y hora:
Responsable:
Fase/tarea:
Estado: En curso | Completado | Bloqueado
Archivos modificados:
Comandos ejecutados:
Resultado verificable:
Siguiente acción:
```
