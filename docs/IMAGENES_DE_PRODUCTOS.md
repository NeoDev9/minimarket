# Imágenes de productos

El formulario valida las imágenes en `ProductRequest` y las guarda mediante
`App\Services\Media\MediaService`. El catálogo las muestra dentro de un marco
cuadrado; para aprovecharlo mejor, se recomienda usar imágenes cuadradas.

## Requisitos de carga

| Campo                     | Valor                                                           |
| ------------------------- | --------------------------------------------------------------- |
| Proporción recomendada    | **1:1 (cuadrada)**                                              |
| Tamaño recomendado        | **800 × 800 px**; es una recomendación, no una regla adicional. |
| Dimensiones aceptadas     | Desde **200 × 200** hasta **4000 × 4000 px**.                   |
| Tamaño máximo del archivo | **4 MB** (`MEDIA_MAX_SIZE=4096`, en KB).                        |
| Formatos aceptados        | JPG, JPEG, PNG y WEBP.                                          |
| Encuadre recomendado      | Producto centrado y completo; fondo neutro o transparente.      |

Se pueden cargar desde **Productos → Nuevo producto / Editar producto**.

## Presentación en el catálogo

- `ProductCard.vue` usa un contenedor `aspect-square` y muestra la imagen con
  `object-contain`; una proporción distinta puede dejar espacio libre dentro del
  marco.
- El nombre del producto ocupa hasta **dos líneas**.
- La cuadrícula usa columnas autoajustables con un ancho mínimo; no tiene un
  número fijo de columnas ni un ancho máximo fijo para cada tarjeta.

## Originales y miniaturas

`MediaService` guarda el original y una miniatura con nombre UUID bajo
`products/tenant_{id}/` en el disco configurado. El controlador de producto usa
el tamaño predeterminado de **400 px** para la miniatura; si GD no está disponible,
se guarda el contenido original como alternativa.

Con `MEDIA_DISK=public` (valor predeterminado), los archivos locales se sirven
desde `/storage/...`; crea el enlace con `php artisan storage:link`. `MEDIA_DISK`
también puede configurarse como `s3`. Consulta [Configuración del entorno](CONFIGURACION.md)
para más detalles.

## Comprobantes impresos

Las imágenes de productos se muestran en POS, catálogo y detalle de venta en
pantalla, pero se ocultan al imprimir el comprobante. La impresión usa el nombre,
SKU, cantidad, precio y total en una tabla compacta para que la lista continúe
correctamente en varias páginas.
