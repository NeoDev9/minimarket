# Documentación

Índice de guías del repositorio. La referencia de cada página describe el comportamiento que se encuentra en el código actual.

## Empezar

- [Inicio rápido](QUICK_START.md): instalación local, cuentas de demostración, Docker Compose y comprobaciones disponibles.
- [Configuración del entorno](CONFIGURACION.md): variables de `.env.example`, correo Resend/SMTP, colas, servicios externos y almacenamiento.
- [Despliegue con Docker Compose](QUICK_START.md#despliegue-con-docker-compose): imagen de producción, configuración MySQL y requisitos de Dokploy.

## Usar el sistema

- [Guía de lógica del sistema](GUIA_LOGICA_SISTEMA.md): módulos, permisos, reglas de negocio y flujos operativos.
- Los usuarios nuevos deben verificar su correo antes de acceder a los módulos operativos; verificación y recuperación se procesan mediante `queue`.
- Los comprobantes se pueden imprimir desde el detalle de venta en formato A4, con los datos de la tienda y sin imágenes de productos en la impresión.

## Desarrollar

- [Arquitectura](ARCHITECTURE.md): stack, límites de módulos, permisos y flujo de solicitudes.
- [Guía de contribución](CONTRIBUTING.md): instalación para desarrollo, pruebas y verificaciones disponibles.

## Imágenes de productos

- [Especificación de imágenes](IMAGENES_DE_PRODUCTOS.md): validación y presentación en el catálogo.
- [Prompts para imágenes](PROMPTS_IMAGENES_50_PRODUCTOS.md): ejemplos y lista de productos; las dimensiones son recomendaciones, no requisitos adicionales del formulario.
