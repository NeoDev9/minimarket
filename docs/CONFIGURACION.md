# Configuración del entorno

La plantilla de variables está en `.env.example`. Cópiala a `.env` para el entorno local y configura los secretos fuera del repositorio. Cada variable debe declararse una sola vez.

## Aplicación y base de datos

| Variable                                                          | Uso y valor predeterminado                                             |
| ----------------------------------------------------------------- | ---------------------------------------------------------------------- |
| `APP_NAME`                                                        | Nombre de la aplicación; la plantilla lo inicia como `Laravel`.        |
| `APP_ENV`                                                         | Entorno Laravel; la plantilla usa `local`.                             |
| `APP_KEY`                                                         | Clave de cifrado; genera una con `php artisan key:generate`.           |
| `APP_DEBUG`                                                       | Depuración local; no habilitarla en producción.                        |
| `APP_URL`                                                         | URL base; la plantilla usa `http://localhost:8000`.                    |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE`                               | Idioma; el proyecto usa `es`.                                          |
| `APP_FAKER_LOCALE`                                                | Locale de datos de prueba; el proyecto usa `es_PE`.                    |
| `DB_CONNECTION`                                                   | La plantilla usa `sqlite`. `config/database.php` también define MySQL. |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Parámetros para la conexión MySQL; están comentados en `.env.example`. |

Al ejecutar pruebas, `phpunit.xml` selecciona MySQL y la base `minimarket_testing`. Configura una base de pruebas separada antes de lanzar `php artisan test`.

## Sesión, caché, colas y correo

La plantilla configura `SESSION_DRIVER=database`, `CACHE_STORE=database` y `QUEUE_CONNECTION=database`. El correo se registra con `MAIL_MAILER=log` en local; las credenciales SMTP deben configurarse si se requiere enviar correo real. `BROADCAST_CONNECTION`, `LOG_CHANNEL` y `LOG_LEVEL` controlan difusión y registros de Laravel.

### Correo y colas

Los usuarios nuevos deben verificar su correo antes de acceder a los módulos
operativos. Las notificaciones de verificación y recuperación implementan
`ShouldQueue`, por lo que el worker debe permanecer activo:

```bash
php artisan queue:work
```

Para producción, Resend puede usarse mediante SMTP:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.resend.com
MAIL_PORT=587
MAIL_USERNAME=resend
MAIL_PASSWORD=<api-key-de-resend>
MAIL_FROM_ADDRESS=no-reply@dominio-verificado.com
MAIL_FROM_NAME="Minimarket"
QUEUE_CONNECTION=database
```

El dominio remitente debe estar verificado en Resend. No guardes la API key en
Git ni en documentación pública. Después de cambiar variables con configuración
cacheada, ejecuta `php artisan optimize:clear` y reinicia o redeploya `app` y `queue`.

## Archivos e imágenes

| Variable                   | Uso y valor predeterminado                                                                                                                                                                            |
| -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `FILESYSTEM_DISK`          | Disco predeterminado de Laravel (`local` en la plantilla).                                                                                                                                            |
| `MEDIA_DISK`               | Disco específico de imágenes (`public` por defecto); acepta `public` o `s3` según `config/media.php`.                                                                                                 |
| `MEDIA_MAX_SIZE`           | Tamaño máximo de subida en KB; `4096` equivale a 4 MB.                                                                                                                                                |
| `MEDIA_ALLOWED_EXTENSIONS` | Valor declarado en la configuración; la validación de producto fija actualmente `jpg`, `jpeg`, `png` y `webp` en `ProductRequest`, por lo que cambiar esta variable no cambia los formatos aceptados. |
| `MEDIA_THUMBNAIL_SIZE`     | Valor declarado en la configuración, pero el controlador de producto no lo pasa al servicio; las miniaturas usan el valor predeterminado de `400` píxeles de `MediaService`.                          |

`MediaService` lee `MEDIA_DISK`, por lo que cambiar solo `FILESYSTEM_DISK` no cambia el disco de imágenes. Con `MEDIA_DISK=public`, ejecuta `php artisan storage:link` para servir archivos desde `/storage`. Las imágenes deben medir entre 200×200 y 4000×4000 píxeles; el formato cuadrado se recomienda porque el catálogo las muestra en un marco 1:1.

El comprobante impreso usa el logo configurado en la tienda. Si no existe, busca
un logo de respaldo en `public/img/logo.png`; esa imagen se muestra en el
encabezado del comprobante A4. Las imágenes de productos no se imprimen.

Para usar S3, configura `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` y, si corresponde, `AWS_URL`, `AWS_ENDPOINT` o `AWS_USE_PATH_STYLE_ENDPOINT`. Los tres valores `AWS_CLOUDFRONT_*` comentados en la plantilla no tienen una integración activa en la configuración de la aplicación.

## Nubefact

Para emitir comprobantes, configura la ruta y el token proporcionados por Nubefact. No publiques estos secretos.

| Variable                                                                    | Uso y valor predeterminado                                                          |
| --------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `NUBEFACT_ENABLED`                                                          | Habilita la integración; predeterminado `true`.                                     |
| `NUBEFACT_RUTA`, `NUBEFACT_TOKEN`                                           | Credenciales necesarias para conectar la cuenta.                                    |
| `NUBEFACT_BASE_URL`                                                         | Base HTTP; predeterminado `https://api.nubefact.com/api/v1`. Es opcional en `.env`. |
| `NUBEFACT_TIMEOUT`, `NUBEFACT_CONNECT_TIMEOUT`                              | Tiempos máximos en segundos; `30` y `5`.                                            |
| `NUBEFACT_SERIE_FACTURA`, `NUBEFACT_SERIE_BOLETA`                           | Series de factura y boleta; `F001` y `B001`.                                        |
| `NUBEFACT_SERIE_NOTA_CREDITO_FACTURA`, `NUBEFACT_SERIE_NOTA_CREDITO_BOLETA` | Series de notas de crédito; `FC01` y `BC01`.                                        |
| `NUBEFACT_IGV_PERCENTAGE`                                                   | Porcentaje de IGV; `18`.                                                            |
| `NUBEFACT_BOLETA_DOCUMENT_FROM`                                             | Umbral desde el cual la boleta requiere documento; `700`.                           |
| `NUBEFACT_CURRENCY`                                                         | Moneda; predeterminado `PEN`. Es opcional en `.env`.                                |
| `NUBEFACT_SEND_TO_CUSTOMER`                                                 | Envío al cliente; predeterminado `false`.                                           |

Los valores de ejemplo `aqui` y los valores vacíos son marcadores: reemplázalos por credenciales de una cuenta válida. Para que Laravel vuelva a leer cambios luego de cachear configuración, ejecuta `php artisan config:clear`.

## Consulta de DNI/RUC

La consulta usa apisperu a través de `config/services.php`:

| Variable                     | Uso y valor predeterminado                             |
| ---------------------------- | ------------------------------------------------------ |
| `RENIEC_API_URL`             | API de apisperu; `https://dniruc.apisperu.com/api/v1`. |
| `RENIEC_API_TOKEN`           | Token del proveedor.                                   |
| `RENIEC_API_CONNECT_TIMEOUT` | Tiempo máximo para conectar; `3` segundos.             |
| `RENIEC_API_TIMEOUT`         | Tiempo máximo de respuesta; `10` segundos.             |

Las consultas necesitan un token válido. Sin credenciales, las funciones que llaman al proveedor no podrán obtener datos externos.

## Monitoreo con Laravel Pulse

Pulse guarda observabilidad dentro de la base de datos de Laravel. El panel se
abre en `/pulse` y el gate `viewPulse` permite el acceso únicamente a usuarios
con rol `superadmin`. Los administradores de tienda, cajeros e invitados
reciben `403`.

| Variable                                                 | Uso y valor inicial                                                                                       |
| -------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `PULSE_ENABLED`                                          | Interruptor general de captura; `true`. Puede ponerse en `false` temporalmente sin detener la aplicación. |
| `PULSE_STORAGE_DRIVER`                                   | Persistencia de Pulse; `database`.                                                                        |
| `PULSE_STORAGE_KEEP`                                     | Retención de entradas; `7 days`. Pulse recorta automáticamente datos anteriores.                          |
| `PULSE_INGEST_DRIVER`                                    | Ingesta local con `storage`, sin exportación de red por solicitud.                                        |
| `PULSE_CACHE_DRIVER`                                     | Caché usada por resultados, locks y la señal de reinicio; `database`.                                     |
| `PULSE_SERVER_NAME`                                      | Nombre estable y único del servidor mostrado en Pulse.                                                    |
| `PULSE_SERVER_DIRECTORIES`                               | Directorios cuyo disco se mide, separados por `:`; `/` inicialmente.                                      |
| `PULSE_*_SAMPLE_RATE`                                    | Muestreo de cada recorder; `1` durante la validación inicial.                                             |
| `PULSE_SLOW_*_THRESHOLD`                                 | Umbral en milisegundos; `1000` inicialmente.                                                              |
| `PULSE_USER_JOBS_ENABLED`, `PULSE_USER_REQUESTS_ENABLED` | Permanecen en `false` para no capturar actividad identificable por usuario.                               |

La configuración habilita solicitudes y consultas lentas, excepciones, colas,
jobs lentos, caché, solicitudes HTTP salientes lentas y servidores. Excluye
`/pulse` y `/up` de las solicitudes lentas, agrupa las URLs salientes por host
y normaliza claves de caché derivadas de documentos. Las métricas
personalizadas solo usan `tienda_id` y muestran solicitudes, errores 5xx,
tasa de error y duración promedio/máxima.

Para una comprobación única:

```powershell
php artisan pulse:check --once
```

En producción, `pulse:check` es un proceso de larga duración. En un VPS con
Supervisor puede usarse una configuración equivalente a esta, sustituyendo la
ruta y el usuario:

```ini
[program:minimarket-pulse-check]
command=php /ruta/de/la/aplicacion/artisan pulse:check
directory=/ruta/de/la/aplicacion
user=www-data
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=/var/log/supervisor/minimarket-pulse-check.log
```

Durante cada despliegue, después de actualizar el código y la configuración,
ejecuta `php artisan pulse:restart`; la señal usa el driver definido en
`PULSE_CACHE_DRIVER`. En Laravel Cloud u otro administrador de procesos,
registra el mismo comando `php artisan pulse:check` como proceso persistente.

En este equipo Windows, Pulse 1.11 encontró que `wmic` no está instalado: el
disco se registró correctamente, pero CPU y memoria quedaron en cero. Esta es
una limitación de la herramienta del sistema local; antes de producción se
debe ejecutar `pulse:check --once` en el servidor final y confirmar valores no
cero en la tarjeta Servers.

Pulse no puede avisar cuando toda la aplicación está caída. La ruta pública
`/up` debe ser consultada por un monitor externo. Después de un despliegue,
comprueba `/up`, inicia sesión como superadministrador, abre `/pulse`, confirma
la tarjeta por tienda y verifica que el proceso `pulse:check` continúa activo.
