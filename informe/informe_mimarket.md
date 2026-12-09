# PROYECTO DE TECNOLOGÍAS DE INFORMACIÓN PARA MINIMARKET (ENFOQUE PMI)

**Nombre del proyecto:** Implementación y puesta en operación del sistema Minimarket SaaS  
**Versión del documento:** 1.0  
**Fecha:** 6 de diciembre de 2026  
**Estado:** Documento base para evaluación y planificación; requiere validación de la empresa usuaria.  
**Ámbito:** Sistema web de gestión comercial para minimarkets en Perú.

> **Criterio de lectura.** Este informe distingue entre **situación implementada**, documentada en el repositorio del sistema, y **propuesta de gestión**, que debe aprobar la empresa antes de ejecutarse. El repositorio no identifica la razón social, ubicación, número de locales, responsables, presupuesto aprobado, infraestructura de producción ni resultados de una implantación real. Por eso esos datos se marcan como **pendientes de validación** y no se presentan como hechos.

## CAPÍTULO I. RESUMEN EJECUTIVO

### 1.1 Descripción del proyecto

El proyecto comprende la preparación, configuración, validación y puesta en operación de **Minimarket SaaS**, una aplicación web para administrar operaciones de una o varias tiendas desde una plataforma común con separación de datos por tienda. El sistema está desarrollado con Laravel 13, PHP de la serie `^8.3`, Inertia, Vue 3 y TypeScript. La documentación del repositorio describe módulos de catálogo, compras, inventario y kardex, punto de venta (POS), ventas, caja, devoluciones, clientes, usuarios, reportes y administración de tiendas.

La aplicación ya cuenta con código y documentación funcional. Este informe, por tanto, no afirma que el producto esté desplegado ni aceptado por una empresa determinada: organiza el trabajo pendiente de descubrimiento del negocio, preparación de infraestructura, configuración de servicios, migración —si corresponde—, pruebas de aceptación, capacitación y salida a producción.

### 1.2 Problema u oportunidad de negocio

La oportunidad es centralizar y hacer trazables los procesos habituales de un minimarket: registrar productos y compras, mantener existencias, vender, controlar efectivo y consultar resultados. Si dichos procesos se realizan en herramientas separadas o con registros manuales, podrían existir diferencias de stock, demoras para consolidar ventas, errores de arqueo o falta de trazabilidad. **Estas condiciones son hipótesis por comprobar en el diagnóstico de cada empresa; el repositorio no acredita que una organización concreta las padezca.**

La solución ofrece un flujo relacionado entre compra recibida, actualización del inventario, venta en POS, movimiento de salida, registro de caja y eventual devolución. También puede integrarse con Nubefact para comprobantes electrónicos y con apisperu para consultas de DNI/RUC, siempre que se disponga de credenciales y configuración válidas.

### 1.3 Objetivos estratégicos

- Estandarizar en un solo sistema las operaciones comerciales cubiertas por el alcance.
- Mejorar la trazabilidad de existencias y de sus entradas, salidas, ventas y devoluciones.
- Facilitar el control de ventas y efectivo mediante caja y reportes por periodo.
- Proteger la información mediante permisos por rol y aislamiento de datos por tienda.
- Proporcionar una base tecnológica que pueda dar servicio a más de una tienda, sujeto a capacidad e infraestructura aprobadas.
- Reducir errores operativos y tiempos de consulta, midiendo la situación inicial antes de atribuir mejoras al sistema.

### 1.4 Beneficios esperados

| Beneficio esperado                      | Mecanismo                                                                      | Evidencia a recopilar                                              |
| --------------------------------------- | ------------------------------------------------------------------------------ | ------------------------------------------------------------------ |
| Mayor visibilidad de existencias        | Stock y kardex asociados a compras, ventas, ajustes y devoluciones             | Diferencias entre conteo físico y sistema antes/después del piloto |
| Registro uniforme de ventas             | Flujo POS con productos, cantidades, comprobante y método de pago              | Porcentaje de ventas del piloto registradas en el sistema          |
| Mejor control de caja                   | Apertura, efectivo esperado, conteo y diferencia al cierre                     | Diferencias de caja por turno                                      |
| Menos trabajo de consolidación          | Dashboard, reportes y exportaciones disponibles                                | Tiempo empleado en elaborar reportes comparables                   |
| Responsabilidades más claras            | Roles de superadministrador, administrador y cajero                            | Revisión de permisos y registro de usuarios activos                |
| Trazabilidad de clientes y comprobantes | Datos de cliente ligados a la venta y estado de emisión cuando se use Nubefact | Muestra de registros y comprobantes aceptados/rechazados           |

Los beneficios son esperados, no resultados medidos. Las líneas base y metas se deberán aprobar y medir durante el levantamiento y el piloto.

### 1.5 Alcance general

Incluye evaluar procesos y datos de la empresa usuaria; configurar una instancia; preparar usuarios y permisos; validar catálogo, ventas, caja, compras, inventario, devoluciones y reportes; habilitar integraciones contratadas; capacitar a administradores y cajeros; ejecutar un piloto y definir soporte. La migración de datos históricos, la infraestructura productiva y las adaptaciones funcionales se confirmarán después del análisis de brechas.

No se presume que el sistema sustituya contabilidad, planillas, ERP, tienda virtual, sistema de pagos o servicios del proveedor tributario. Tampoco se incluyen desarrollos nuevos, licencias comerciales, equipos o servicios cloud sin aprobación y cotización.

### 1.6 Inversión estimada

**Monto total: pendiente de cotización y aprobación.** No hay tarifas, proveedor de alojamiento, número de usuarios/locales, carga de datos, nivel de soporte ni duración contratada en la información disponible; asignar una suma concreta sería inventar un presupuesto.

El presupuesto preliminar deberá calcularse con esta estructura:

| Partida                               | Base para estimar                                                              | Estado                              |
| ------------------------------------- | ------------------------------------------------------------------------------ | ----------------------------------- |
| Levantamiento y gestión               | Horas del equipo × tarifa acordada                                             | Por cotizar                         |
| Configuración, despliegue y seguridad | Entorno, dominio, certificados, base de datos y horas técnicas                 | Por definir                         |
| Migración y depuración de datos       | Fuentes, volumen, calidad y método de importación aprobado                     | Depende del diagnóstico             |
| Integraciones                         | Planes y credenciales de Nubefact, apisperu u otros proveedores                | Opcionales; cotizar con proveedores |
| Equipos y conectividad                | Computadoras, lector de código, impresora, red y respaldo eléctrico requeridos | Por inventariar                     |
| Capacitación y soporte                | Usuarios, sesiones, materiales y periodo de acompañamiento                     | Por definir                         |
| Contingencia                          | Reserva propuesta de 10–15 % de costos directos, sujeta a aprobación           | No aprobada                         |

La solución usa tecnologías de código abierto en su stack, pero esto no implica que alojamiento, operación, servicios externos o soporte sean gratuitos.

### 1.7 Indicadores de éxito

Los objetivos numéricos de la tabla son **metas iniciales propuestas**, no niveles actuales ni SLA contratados. Se deben ajustar a la operación real y verificar con datos del piloto.

| Indicador                     | Definición inicial                                              | Meta propuesta para aceptación                          | Fuente / frecuencia                           |
| ----------------------------- | --------------------------------------------------------------- | ------------------------------------------------------- | --------------------------------------------- |
| Adopción de ventas            | Ventas registradas en el sistema / ventas del periodo observado | ≥ 95 % durante el piloto, tras estabilización           | Caja y conteo operativo / diario              |
| Exactitud de inventario       | Productos de muestra sin diferencia / productos contados        | ≥ 95 % en muestra acordada                              | Conteo físico vs. sistema / semanal en piloto |
| Cierres conciliados           | Sesiones cerradas con diferencia explicada / sesiones cerradas  | ≥ 95 %                                                  | Sesiones de caja / semanal                    |
| Disponibilidad                | Minutos disponibles / minutos acordados de servicio             | Meta inicial ≥ 99,5 % mensual; requiere monitor externo | Monitor sobre `/up` / mensual                 |
| Tiempo de respuesta           | Percentil 95 de solicitudes críticas en entorno de aceptación   | ≤ 2,5 s como objetivo inicial; medir con carga acordada | Monitor/APM / durante UAT y operación         |
| Incidencias críticas abiertas | Incidentes P1 sin resolución o mitigación                       | 0 al autorizar producción                               | Mesa de ayuda / diario                        |
| Satisfacción                  | Promedio de encuesta acordada a usuarios piloto                 | ≥ 4/5                                                   | Encuesta / cierre del piloto                  |

## CAPÍTULO II. ANÁLISIS ORGANIZACIONAL

### 2.1 Información de la empresa

La solución está orientada a empresas que operan minimarkets en Perú. Los datos de la organización que contratará o usará el sistema deben completarse en el inicio del proyecto.

| Dato                            | Situación                                                                                            |
| ------------------------------- | ---------------------------------------------------------------------------------------------------- |
| Razón social / nombre comercial | Pendiente de confirmar                                                                               |
| RUC y domicilio fiscal          | Pendientes; obtener por canal autorizado, no incluir aquí datos personales innecesarios              |
| Número y ubicación de tiendas   | Pendiente de levantamiento                                                                           |
| Representante / patrocinador    | Pendiente de nombramiento                                                                            |
| Cantidad de usuarios y turnos   | Pendiente de levantamiento                                                                           |
| Giro del negocio                | Venta minorista de abarrotes y productos de consumo en minimarket; confirmar actividades específicas |

**Misión propuesta (no oficial):** atender las necesidades cotidianas de los clientes mediante una operación de minimarket ordenada, confiable y cercana. La empresa debe aprobar o reemplazar este texto.

**Visión propuesta (no oficial):** consolidar una operación eficiente y sostenible, apoyada por información oportuna, control de inventario y servicio consistente en cada tienda. La empresa debe aprobar o reemplazar este texto.

**Organigrama funcional de referencia (propuesto):**

```text
Gerencia / patrocinador del negocio
├── Administrador de tienda
│   ├── Cajeros
│   └── Personal de reposición / almacén (si aplica)
└── Soporte tecnológico / proveedor del sistema
```

Este organigrama es una referencia para identificar usuarios; no representa la estructura real de una empresa concreta. En la aplicación, los roles técnicos documentados son `superadmin` (gestión de plataforma/tiendas), `admin` (operación y configuración de tienda) y `cajero` (POS, caja y devoluciones). La asignación organizacional deberá mapearse a esos permisos.

**Procesos principales del negocio:** abastecimiento y recepción; mantenimiento del catálogo; control de existencias; venta y emisión opcional de comprobantes; apertura y cierre de caja; devoluciones; administración de usuarios; revisión de resultados y atención al cliente.

### 2.2 Diagnóstico de la situación actual (AS-IS)

#### Infraestructura tecnológica

El repositorio contiene una aplicación web Laravel 13 con backend PHP, frontend Inertia/Vue 3/TypeScript, Tailwind CSS 4 y Vite Plus. SQLite aparece como base de datos predeterminada en `.env.example`; la configuración admite MySQL. Laravel Pulse está configurado para observabilidad interna y persistencia en base de datos. El sistema permite almacenamiento local/público y contempla configuración S3.

No se encontró evidencia suficiente para afirmar que exista un servidor productivo, dominio, topología de red, política de copias de seguridad, proveedor cloud, firewall, dispositivos instalados, capacidad medida o SLA en servicio. Deben inventariarse durante el diagnóstico. Pulse no sustituye un monitor externo de disponibilidad; `/up` está previsto como endpoint de comprobación.

#### Sistemas existentes

El único sistema confirmado por la documentación del proyecto es Minimarket SaaS y sus herramientas de desarrollo y prueba. Se desconocen los sistemas contables, hojas de cálculo, POS previos, servicios de correo, pasarelas de pago o métodos manuales que use una empresa cliente. El equipo de negocio debe entregar ese inventario.

#### Problemas identificados

- **Brechas de información del proyecto:** razón social usuaria, procesos reales, volúmenes, responsables, infraestructura y presupuesto no constan en el repositorio.
- **Riesgos de puesta en operación:** falta confirmar servidor, copias de seguridad y recuperación, monitor externo, soporte y pruebas de aceptación de la empresa.
- **Dependencia de configuración externa:** Nubefact y apisperu requieren credenciales válidas; su disponibilidad, tarifas y condiciones dependen de sus proveedores.
- **Riesgo de calidad de datos:** el repositorio no documenta una migración de datos de una empresa ni un cargador validado para su legado.
- **Riesgo de adopción:** capacitación, conectividad, lectores e impresoras deben validarse en la tienda.

Estos puntos son hallazgos de preparación y no significan que se haya medido una falla en producción.

#### Análisis FODA tecnológico

| Categoría     | Análisis                                                                                                                                                                                                                                                               |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Fortalezas    | Módulos operativos conectados y documentación funcional existente; aislamiento por tienda y permisos por rol; stack web mantenible, pruebas backend con Pest y observabilidad con Pulse; lector HID compatible con entrada de teclado.                                 |
| Oportunidades | Unificar la operación de varias tiendas; formalizar indicadores; mejorar trazabilidad y análisis de ventas/stock; habilitar comprobantes electrónicos y consulta de DNI/RUC cuando proceda; establecer respaldo, capacitación y soporte.                               |
| Debilidades   | Entorno productivo, SLA, costo y responsables aún no documentados; SQLite es la opción de plantilla y el motor de producción debe seleccionarse y probarse; no hay evidencia de pruebas de rendimiento/UAT de una tienda real ni de migración de datos legados.        |
| Amenazas      | Caídas de conectividad, servidor o proveedores externos; exposición de credenciales o datos personales por configuración inadecuada; errores de digitación, catálogo incompleto, pérdida de datos, resistencia al cambio y cambios normativos o de costos de terceros. |

### 2.3 Necesidades del negocio

**Necesidades operativas:** registrar productos por tienda; gestionar proveedores, compras y recepción; reflejar existencias mediante kardex; vender con control de caja y pagos; documentar anulaciones/devoluciones; consultar reportes; administrar accesos y reducir errores de digitación.

**Necesidades estratégicas:** consolidar indicadores sin mezclar información de tiendas; mantener trazabilidad de quién ejecutó una operación; planificar el crecimiento de usuarios/tiendas; definir continuidad y seguridad; contar con métricas para evaluar inventario, caja y adopción.

**Oportunidades de mejora:** establecer catálogo maestro y reglas de codificación; estandarizar apertura/cierre y recepción; formalizar el conteo cíclico; definir los datos mínimos de clientes; medir tiempos de atención; evaluar integraciones solo después de comprobar el proceso y los costos de cada proveedor.

## CAPÍTULO III. FORMULACIÓN DEL PROYECTO

### 3.1 Justificación

**Técnica:** la aplicación existente proporciona una base web modular, con backend Laravel, vistas Inertia/Vue, modelos persistentes y rutas protegidas. La arquitectura puede instalarse en un entorno compatible; el despliegue concreto debe diseñarse, dimensionarse y validarse.

**Económica:** se espera reducir reprocesos y mejorar visibilidad de operación, pero el retorno no puede cuantificarse hasta medir costos actuales, ventas, mermas, horas administrativas, costo de implantación y operación. Se calculará el ROI con datos de la empresa y un periodo aprobado; no se promete ahorro no medido.

**Operativa:** los módulos reflejan procesos clave del minimarket y definen roles distintos. Su éxito depende de capacitación, conectividad, procedimientos claros y conciliación con la operación física.

**Estratégica:** el diseño multi-tienda y los reportes pueden apoyar una operación estandarizada y escalable, sujeto a capacidad técnica y a las necesidades comprobadas.

**Legal:** al tratar datos de ventas, usuarios y eventualmente DNI/RUC, la empresa debe evaluar obligaciones aplicables en Perú —incluyendo protección de datos personales, conservación documental, comprobantes electrónicos y obligaciones tributarias— con asesoría competente. La integración con Nubefact no constituye por sí sola una certificación de cumplimiento; la validez depende de la configuración, credenciales, reglas vigentes y respuesta del proveedor/SUNAT.

### 3.2 Objetivos

#### Objetivo General

Preparar e implementar de manera controlada Minimarket SaaS para apoyar la administración de la operación comercial de la empresa usuaria, asegurando configuración adecuada, datos iniciales validados, permisos acordes a responsabilidades, aceptación funcional, capacitación y un plan de soporte/continuidad aprobado.

#### Objetivos Específicos

1. Levantar y aprobar procesos, usuarios, datos, necesidades de integración y línea base de indicadores.
2. Configurar un ambiente de prueba y uno de producción con base de datos, almacenamiento y secretos administrados de forma segura.
3. Validar mediante casos de prueba los flujos de catálogo, compras, kardex, POS, caja, devoluciones y reportes.
4. Verificar el aislamiento de datos entre tiendas y los permisos de cada rol.
5. Migrar únicamente los datos aprobados, después de depurarlos y validar una muestra; si no existe migración autorizada, iniciar con catálogo y saldos aprobados.
6. Capacitar a los usuarios asignados y ejecutar un piloto con criterios de salida previamente acordados.
7. Entregar documentación operativa y técnica, procedimiento de respaldo/restauración, soporte y acta de aceptación.

### 3.3 Alcance

#### Incluye

- Descubrimiento del negocio, mapa de procesos y requisitos de la empresa usuaria.
- Configuración de aplicación, entorno, base de datos, almacenamiento, usuarios y parámetros acordados.
- Validación de productos, categorías, proveedores y saldos iniciales conforme a un método aprobado.
- Pruebas de roles, separación por tienda y flujos funcionales cubiertos por el producto.
- Configuración y pruebas de integraciones externas que la empresa contrate y autorice.
- Capacitación, piloto, soporte inicial y transferencia operativa.
- Seguimiento de indicadores, riesgos, incidencias, cambios y aceptación.

#### No incluye

- Contabilidad, planillas, compras electrónicas, comercio electrónico, delivery, fidelización o integración con hardware especializado, salvo cambio aprobado.
- Desarrollo de nuevos módulos o modificación del producto fuera de los requisitos aceptados.
- Compra de equipos, licencias, plan de Nubefact, servicio apisperu, dominio o alojamiento no presupuestados.
- Migración automática desde un sistema anterior sin diagnóstico, mapeo, herramienta y aprobación específica.
- Asesoría legal/tributaria, auditoría de seguridad certificada o garantía de aceptación de comprobantes por terceros.
- Operación permanente, soporte 24/7 o SLA comercial no contratado.

### 3.4 Restricciones

- Los datos y procesos de la empresa no están disponibles en el repositorio y deben ser provistos por responsables autorizados.
- El ambiente deberá cumplir requisitos de PHP `^8.3`, Composer, Node/npm y un motor de base de datos compatible; pruebas actuales se configuran para MySQL `minimarket_testing` y no deben apuntar a producción.
- La emisión electrónica y la consulta de documentos dependen de credenciales, conectividad y servicio de terceros.
- El alcance debe respetar las capacidades actuales del producto; brechas funcionales pasan por control de cambios.
- Los datos reales, credenciales y secretos no deben compartirse en repositorios ni incluirse en este informe.
- Fechas, presupuesto, usuarios, tiendas, disponibilidad objetivo y soporte quedan sujetos a aprobación contractual.

### 3.5 Supuestos

- La empresa nombrará un patrocinador, un responsable operativo y usuarios clave con tiempo para validar el producto.
- Se facilitarán datos de prueba o datos reales autorizados, con medidas de minimización y protección apropiadas.
- La conectividad y equipos necesarios estarán disponibles en las ubicaciones piloto.
- El proveedor de infraestructura podrá ofrecer respaldos, monitoreo y acceso administrativo adecuados.
- Las credenciales de terceros se obtendrán por canales seguros y el cliente asumirá las condiciones del proveedor.
- Las fechas y metas propuestas en este documento son referenciales hasta que se aprueben alcance, presupuesto y recursos.

## CAPÍTULO IV. GESTIÓN DEL PROYECTO (PMI)

### 4.1 Acta de Constitución del Proyecto

| Elemento               | Definición preliminar                                                                                                                                                          |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Patrocinador           | Gerencia o propietario de la empresa usuaria; nombre pendiente de designación.                                                                                                 |
| Director del Proyecto  | Responsable designado por el patrocinador; nombre pendiente. Coordina alcance, plazo, costo, calidad, riesgos y comunicación.                                                  |
| Objetivos              | Preparar, probar y poner en operación el sistema en el alcance aprobado; capacitar usuarios y transferir soporte.                                                              |
| Presupuesto preliminar | Por cotizar. Se estimará con horas, infraestructura, servicios, capacitación y reserva aprobada (ver 1.6 y 4.3).                                                               |
| Cronograma preliminar  | Propuesta de 8 semanas para una implantación piloto de alcance limitado; se reestimará al conocer número de tiendas, datos e integraciones.                                    |
| Riesgos iniciales      | Datos incompletos; fallas de conectividad/infraestructura; errores de migración; dependencia de terceros; resistencia al cambio; exposición de datos; retraso de credenciales. |
| Autoridad              | El patrocinador aprueba alcance, presupuesto, recursos, cambios mayores y paso a producción. El director coordina actividades dentro de la línea base aprobada.                |

La aprobación de esta acta debe documentarse con nombre, cargo, fecha y firma de patrocinador y director, antes de tratar la propuesta como línea base.

### 4.2 Gestión de Stakeholders

#### Identificación

Patrocinador/gerencia; administrador de tienda; cajeros; personal de inventario y compras si aplica; responsable de TI o proveedor del sistema; soporte; proveedor de infraestructura; proveedor Nubefact; proveedor apisperu; asesor contable/legal cuando sea necesario.

#### Registro

| Interesado                  | Necesidad / expectativa                                           | Participación                   | Estado                                     |
| --------------------------- | ----------------------------------------------------------------- | ------------------------------- | ------------------------------------------ |
| Patrocinador                | Valor, control, costo, riesgos y decisión de aceptación           | Aprueba y resuelve escalaciones | Persona por identificar                    |
| Administrador de tienda     | Configuración, catálogo, compras, inventario, usuarios e informes | Dueño de proceso y UAT          | Persona por identificar                    |
| Cajero                      | Flujo rápido y claro para cobrar, operar caja y devolver          | Pruebas, capacitación y piloto  | Usuarios por identificar                   |
| Personal de almacén/compras | Recepción correcta y registro de stock                            | Validación de compras/kardex    | Confirmar si aplica                        |
| TI / proveedor de soporte   | Instalación, seguridad, respaldo, monitoreo e incidencias         | Responsable técnico             | Persona/proveedor por contratar o designar |
| Proveedores externos        | Disponibilidad, credenciales y soporte de sus servicios           | Habilitación de integración     | Confirmar contratos y contacto             |

#### Matriz Poder–Interés

| Grupo                         | Interesados                                    | Estrategia                                                                 |
| ----------------------------- | ---------------------------------------------- | -------------------------------------------------------------------------- |
| Alto poder / alto interés     | Patrocinador, administrador responsable        | Gestionar de cerca; decisiones y riesgos en comité                         |
| Alto poder / interés medio    | Proveedor de infraestructura, proveedor fiscal | Mantener satisfecho; acordar ventanas, soporte y escalamiento              |
| Poder medio / alto interés    | Cajeros, compras, inventario                   | Mantener informados e involucrar en pruebas/capacitación                   |
| Bajo poder / interés variable | Usuarios indirectos y clientes afectados       | Informar cambios de proceso y recoger retroalimentación cuando corresponda |

La clasificación debe actualizarse cuando se confirmen personas y responsabilidades reales.

#### Estrategias de comunicación

- Reunión de inicio con acta de objetivos, responsables, alcance y acuerdos.
- Reunión semanal del equipo; acta breve con decisiones, tareas, bloqueos y responsables.
- Comité quincenal con patrocinador para costo, plazo, riesgos, cambios y decisiones pendientes.
- Reporte semanal de estado: semáforo de alcance/plazo/costo/calidad, hitos, riesgos e incidencias.
- Comunicación de cambios operativos con anticipación a cajeros y administradores.
- Canal de soporte formal y registro de incidentes; evitar compartir contraseñas o documentos personales en canales abiertos.

### 4.3 Plan para la Dirección del Proyecto

#### Gestión del Alcance

**Requerimientos:** confirmar procesos, usuarios/roles, tiendas, catálogo, inventario inicial, reportes, integraciones y operación fuera de línea (si se requiere; no está documentada como capacidad del producto). Cada requisito se identificará, priorizará, asignará a un responsable y asociará a una prueba de aceptación.

**Entregables:** acta y plan aprobados; diagnóstico AS-IS/TO-BE; matriz de requisitos y trazabilidad; ambientes configurados; registro de migración y conciliación si aplica; resultados de pruebas; material y constancias de capacitación; plan de despliegue, respaldo y reversión; registro de incidencias; acta de aceptación y transferencia.

**EDT (WBS) propuesta:**

```text
1. Dirección del proyecto
   1.1 Acta y gobernanza  1.2 Seguimiento y cambios  1.3 Cierre
2. Descubrimiento
   2.1 Procesos y usuarios  2.2 Datos y sistemas actuales  2.3 Requisitos y criterios de aceptación
3. Preparación técnica
   3.1 Ambientes y base de datos  3.2 Seguridad y accesos  3.3 Respaldo y monitoreo
4. Configuración de la solución
   4.1 Tiendas y usuarios  4.2 Catálogo y parámetros  4.3 Integraciones contratadas
5. Datos
   5.1 Perfilado y depuración  5.2 Carga aprobada  5.3 Conciliación
6. Validación
   6.1 Pruebas funcionales  6.2 Seguridad/roles  6.3 UAT y correcciones
7. Adopción y salida
   7.1 Capacitación  7.2 Piloto  7.3 Despliegue  7.4 Soporte inicial
8. Transferencia y aceptación
   8.1 Manuales  8.2 Operación y soporte  8.3 Cierre formal
```

#### Gestión del Cronograma

**Actividades:** levantamiento; línea base; diseño de entorno; configuración; revisión y carga de datos; pruebas; capacitación; piloto; estabilización; salida y transferencia.

**Hitos y Gantt referencial (semanas posteriores a la autorización):**

| Actividad / hito                     | S1  | S2  | S3  | S4  | S5  | S6  | S7  | S8  |
| ------------------------------------ | :-: | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Inicio, diagnóstico y requisitos     |  ■  |  ■  |     |     |     |     |     |     |
| Diseño de ambiente y seguridad       |     |  ■  |  ■  |     |     |     |     |     |
| Configuración y preparación de datos |     |     |  ■  |  ■  |     |     |     |     |
| Pruebas funcionales e integraciones  |     |     |     |  ■  |  ■  |     |     |     |
| UAT y correcciones                   |     |     |     |     |  ■  |  ■  |     |     |
| Capacitación y piloto                |     |     |     |     |     |  ■  |  ■  |     |
| Salida, soporte y aceptación         |     |     |     |     |     |     |  ■  |  ■  |

Hitos de control: requisitos aprobados (fin S2); entorno y datos listos (fin S4); UAT aprobada (fin S6); autorización de producción (antes de S7); aceptación y transferencia (fin S8). El calendario es ilustrativo, no una fecha comprometida.

**Ruta crítica preliminar:** requisitos aprobados → entorno preparado → datos/configuración validados → UAT aprobada → decisión go/no-go → despliegue y conciliación. Retrasos de credenciales, datos o infraestructura pueden afectar directamente esta ruta. El director debe recalcular duraciones y dependencias con el equipo real; no hay estimaciones de recursos suficientes para una ruta crítica contractual.

#### Gestión de Costos

**Presupuesto:** construir una estimación por paquetes de la EDT, usando horas/roles, tarifas aprobadas, servicios de infraestructura y terceros, equipos, capacitación y soporte. Registrar moneda, impuestos, periodo y supuestos. No existe aún monto aprobado.

**Línea base:** se fija solo tras aprobar alcance, cronograma, cotizaciones y presupuesto; cualquier cambio material requiere análisis y autorización.

**Reserva para contingencias:** se propone evaluar una reserva inicial de 10–15 % de costos directos identificados. El patrocinador define el porcentaje y autoridad de uso tras la evaluación cuantitativa/cualitativa de riesgos; no está incluida en una suma calculada.

#### Gestión de Calidad

**Estándares:** criterios funcionales aprobados; controles de acceso del sistema; prácticas de protección de credenciales/datos; consistencia de datos; revisión del código y estilos definidos por el repositorio; pruebas repetibles y evidencia de aceptación. Aplicar las normas legales que determine la empresa con asesoría correspondiente.

**Indicadores:** cobertura de requisitos críticos probados; defectos por severidad; porcentaje de casos UAT aprobados; diferencias de datos de conciliación; disponibilidad y respuesta medidas. Metas se acuerdan al aprobar la línea base.

**Auditorías:** revisión de permisos y separación de tiendas; configuración de secretos; evidencias de migración; registros de despliegue; resultados de pruebas y respaldos/restauraciones. Auditorías independientes o certificaciones requieren alcance y presupuesto propios.

**Plan de pruebas:** pruebas automatizadas backend existentes con Pest; pruebas de integración de flujos y terceros en ambiente no productivo; pruebas manuales de aceptación con usuarios; pruebas de autorización entre roles/tiendas; pruebas de respaldo/restauración; y evaluación de carga/seguridad proporcional al riesgo. No asumir cobertura o aprobación hasta ejecutar y registrar resultados. La documentación del proyecto indica que no hay runner frontend Vitest/Playwright configurado.

#### Gestión de Recursos

**Equipo del proyecto:** patrocinador; director de proyecto; responsable funcional/administrador; líder técnico; desarrollador o proveedor del sistema; QA; usuarios clave; soporte/infraestructura; asesor contable/legal según integración. Nombres y dedicaciones por confirmar.

**Roles:** patrocinador aprueba; director coordina y reporta; líder técnico configura y despliega; QA conserva evidencias; administrador valida procesos y datos; usuarios clave ejecutan UAT; soporte atiende incidencias; proveedor externo responde por sus servicios contratados.

**Matriz RACI** (R = ejecuta; A = aprueba/responde; C = consultado; I = informado):

| Entregable / decisión           | Patrocinador | Director | Líder técnico | Administrador | Usuarios clave |
| ------------------------------- | :----------: | :------: | :-----------: | :-----------: | :------------: |
| Acta, alcance y presupuesto     |      A       |    R     |       C       |       C       |       I        |
| Requisitos y procesos           |      I       |    A     |       C       |       R       |       C        |
| Entorno, seguridad y despliegue |      I       |    A     |       R       |       C       |       I        |
| Calidad de datos y conciliación |      I       |    A     |       C       |       R       |       C        |
| Pruebas técnicas                |      I       |    A     |       R       |       C       |       C        |
| UAT y aceptación funcional      |      A       |    C     |       C       |       R       |       R        |
| Capacitación y adopción         |      I       |    A     |       C       |       R       |       R        |
| Go/no-go de producción          |      A       |    R     |       C       |       C       |       I        |

La asignación final debe ajustarse a contratos, responsabilidades y cargos reales.

#### Gestión de Comunicaciones

**Comité de proyecto:** patrocinador, director, responsable de negocio y líder técnico; convoca decisiones de alcance, costo, calendario, riesgo y producción.

**Informes:** estado semanal, actas de reuniones, tablero de hitos, registro de riesgos/incidencias y reporte de aceptación. Distribución solo a interesados autorizados.

**Reuniones:** inicio; seguimiento semanal; comité quincenal; revisión de pruebas antes de UAT; go/no-go; retrospectiva y cierre.

**Dashboard:** puede mantenerse como tablero de proyecto (tareas, hitos, presupuesto, riesgos, defectos y KPIs) en herramienta aprobada. Los reportes del producto describen ventas e inventario; no sustituyen por sí mismos al dashboard de gestión del proyecto.

#### Gestión de Riesgos

Escala preliminar: probabilidad (P) e impacto (I) bajo/medio/alto, valorados cualitativamente; la matriz se actualizará en cada comité.

| ID / riesgo                                         |  P  |  I  | Respuesta / responsable                                                                                       |
| --------------------------------------------------- | :-: | :-: | ------------------------------------------------------------------------------------------------------------- |
| R1: datos iniciales incompletos o erróneos          |  M  |  A  | Perfilado, plantilla validada, respaldo de fuente y conciliación; administrador                               |
| R2: entorno productivo o conectividad no disponible |  M  |  A  | Prueba de capacidad, plan alterno y verificación previa; líder técnico                                        |
| R3: credenciales o servicio externo tardíos/caídos  |  M  |  M  | Obtener credenciales temprano, pruebas sandbox y procedimiento manual autorizado; director                    |
| R4: pérdida o exposición de datos/secrets           | B-M |  A  | Mínimo privilegio, secretos fuera del repositorio, respaldos cifrados y respuesta a incidentes; líder técnico |
| R5: errores de permisos o separación multi-tienda   | B-M |  A  | Pruebas negativas con usuarios de prueba y revisión de autorización; QA/líder técnico                         |
| R6: resistencia o uso paralelo no controlado        |  M  |  M  | Involucrar usuarios, capacitar, piloto y criterios de corte; administrador                                    |
| R7: alcance adicional durante implantación          |  A  |  M  | Registro y evaluación de cambios; patrocinador/director                                                       |
| R8: respaldo no restaurable o recuperación lenta    |  M  |  A  | Ensayo de restauración y definición de RPO/RTO antes de producción; soporte técnico                           |

Las calificaciones son iniciales y deben validarse con la empresa; no sustituyen un análisis cuantitativo ni un plan de continuidad aprobado.

#### Gestión de Adquisiciones

**Hardware:** inventariar PCs/tablets, lector de código de barras HID, impresora de comprobantes y red; adquirir solo tras prueba de compatibilidad. El lector debe comportarse como teclado y enviar Enter según la guía funcional.

**Software:** aplicación y dependencias del repositorio; confirmar licencias aplicables y herramientas de operación. No agregar dependencias ni licencias sin aprobación.

**Servicios:** alojamiento, dominio/TLS, copias, monitor externo, soporte, correo y, si se requieren, Nubefact y apisperu. Confirmar precio, SLA, residencia de datos, retención y soporte en contratos.

**Contratos:** registrar proveedor, responsable, alcance, costo, vigencia, tratamiento de datos, niveles de servicio, procedimiento de salida y contacto de escalamiento. No hay contratos confirmados en la información revisada.

#### Gestión de Cambios

**Solicitudes:** registrar identificador, solicitante, problema/beneficio, prioridad, requisitos afectados y evidencia.

**Evaluación:** estimar impacto en alcance, arquitectura, seguridad, datos, cronograma, costos, operación y capacitación; revisar alternativas y riesgos.

**Aprobación:** cambios de línea base requieren patrocinador/comité; cambios menores pueden delegarse si así lo define el acta. No desplegar cambios no aprobados directamente en producción.

**Implementación:** planificar, probar en ambiente separado, actualizar documentación y trazabilidad, obtener aceptación y programar despliegue con reversión posible.

## CAPÍTULO V. ANÁLISIS DE REQUERIMIENTOS

### 5.1 Procesos actuales

El proceso **actual de la empresa usuaria está pendiente de levantamiento**. No se debe inferir que utiliza hojas de cálculo, otro POS o documentos manuales.

El proceso que actualmente refleja el sistema disponible es: administrar catálogo y proveedores; registrar una compra y recibirla para incrementar stock y actualizar costo promedio; registrar ventas pagadas en POS con caja abierta; reducir inventario y registrar movimiento; gestionar devoluciones y su eventual reingreso de stock; cerrar caja comparando efectivo esperado con contado; consultar reportes. La guía funcional describe estos flujos y sus reglas específicas.

### 5.2 Procesos propuestos (TO-BE)

1. **Preparación:** crear tienda y usuarios, asignar roles, configurar ambiente, parámetros, catálogo y saldos aprobados.
2. **Abastecimiento:** seleccionar proveedor, registrar artículos/cantidades/costos y marcar recibida solo cuando la mercadería corresponda; verificar movimiento de kardex.
3. **Venta:** abrir caja; escanear/buscar productos; seleccionar cliente/comprobante cuando aplique; registrar pago; confirmar venta; entregar comprobante si se emitió.
4. **Cierre:** contar efectivo físico, comparar con efectivo esperado, registrar diferencia y dejar evidencia conforme al procedimiento interno.
5. **Devolución:** localizar una venta elegible, limitar cantidades a lo aún no devuelto, registrar motivo y destino del producto; el reembolso en efectivo exige una sesión abierta del cajero que procesa la devolución, mientras que el reembolso digital queda pendiente hasta su confirmación. Validar con la empresa si esta asignación de caja coincide con su procedimiento.
6. **Control:** revisar reportes, productos de bajo stock, movimientos y discrepancias; documentar decisiones de reposición y ajuste.
7. **Soporte:** registrar incidentes, proteger datos, asignar prioridad, resolver y documentar causa y solución.

### 5.3 Requerimientos funcionales

| ID    | Requerimiento                                                                                  | Prioridad | Criterio de aceptación resumido                                                                                                                                                                                |
| ----- | ---------------------------------------------------------------------------------------------- | :-------: | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| RF-01 | Autenticar usuarios y gestionar funciones de perfil/seguridad.                                 |   Alta    | Usuario autorizado inicia sesión; invitado no accede a módulos protegidos.                                                                                                                                     |
| RF-02 | Administrar tiendas de la plataforma.                                                          |   Alta    | Solo superadmin gestiona tiendas; operación queda asociada a la tienda correcta.                                                                                                                               |
| RF-03 | Aplicar roles y permisos a administración, POS, caja y reportes.                               |   Alta    | Intentos no autorizados reciben denegación del servidor, no solo ocultamiento de interfaz.                                                                                                                     |
| RF-04 | Administrar categorías y catálogo de productos por tienda.                                     |   Alta    | CRUD autorizado; SKU/código de barras respeta unicidad definida por tienda.                                                                                                                                    |
| RF-05 | Registrar compras y sus detalles.                                                              |   Alta    | Guarda proveedor, fechas, estado, items, cantidades y costos.                                                                                                                                                  |
| RF-06 | Procesar una recepción una sola vez.                                                           |   Alta    | Al recibir suma existencias, crea kardex y actualiza costo promedio sin duplicación.                                                                                                                           |
| RF-07 | Registrar entradas y salidas manuales de inventario.                                           |   Alta    | Exige producto, dirección, cantidad y motivo; deja movimiento trazable.                                                                                                                                        |
| RF-08 | Buscar productos en POS y aceptar código de barras o SKU.                                      |   Alta    | Producto disponible puede agregarse; inexistente o sin stock informa al usuario.                                                                                                                               |
| RF-09 | Registrar ventas con una forma de pago soportada.                                              |   Alta    | Efectivo valida monto recibido y calcula vuelto; métodos electrónicos registran pago exacto.                                                                                                                   |
| RF-10 | Exigir caja abierta para registrar una venta POS.                                              |   Alta    | No permite completar operación si no hay sesión de caja abierta.                                                                                                                                               |
| RF-11 | Controlar stock y trazabilidad por venta/anulación.                                            |   Alta    | Venta pagada genera salida; anulación permitida repone stock según autorización/reglas.                                                                                                                        |
| RF-12 | Gestionar clientes vinculados a venta y consulta documental opcional.                          |   Media   | Reglas de DNI/RUC y cliente genérico se aplican; integración requiere token válido.                                                                                                                            |
| RF-13 | Emitir boleta/factura opcional a través de Nubefact y conservar respuesta.                     |   Media   | Registra estado/respuesta; permite reintento conforme a reglas y credenciales vigentes.                                                                                                                        |
| RF-14 | Gestionar devoluciones y reembolso.                                                            |   Alta    | Limita cantidades a lo pendiente; registra el destino de inventario; exige sesión de caja abierta para reembolso en efectivo y lo asocia a esa sesión; deja el reembolso digital pendiente hasta confirmación. |
| RF-15 | Abrir/cerrar caja y conservar datos de arqueo.                                                 |   Alta    | Calcula efectivo esperado y diferencia; pagos no efectivo se muestran aparte.                                                                                                                                  |
| RF-16 | Consultar dashboard y reportes de tienda.                                                      |   Media   | Métricas quedan limitadas a tienda y periodo autorizados.                                                                                                                                                      |
| RF-17 | Exportar reportes CSV, Excel y PDF.                                                            |   Media   | Exporta los datos autorizados del periodo seleccionado.                                                                                                                                                        |
| RF-18 | Gestionar usuarios de una tienda y datos básicos de tienda.                                    |   Alta    | Administrador opera solo sobre su ámbito autorizado.                                                                                                                                                           |
| RF-19 | Mostrar observabilidad interna a superadmin y permitir comprobación externa de disponibilidad. |   Media   | `/pulse` restringido; `/up` disponible para monitor según configuración.                                                                                                                                       |

Los requisitos RF describen las capacidades documentadas actualmente y deben confirmarse contra la versión instalada y los criterios específicos del cliente antes de firmar aceptación.

### 5.4 Requerimientos no funcionales

| ID                    | Requisito / propuesta verificable                                                                                                                |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------ |
| RNF-01 Seguridad      | TLS en producción; secretos fuera del repositorio; mínimo privilegio; contraseñas protegidas; pruebas de acceso y separación entre tiendas.      |
| RNF-02 Disponibilidad | Acordar horario y meta mensual; 99,5 % es meta inicial propuesta, no SLA vigente. Monitor externo debe consultar `/up`.                          |
| RNF-03 Rendimiento    | Medir con carga representativa; meta inicial de percentil 95 ≤ 2,5 s para operaciones acordadas, excepto dependencias externas.                  |
| RNF-04 Integridad     | Operaciones de compra, venta, stock, devolución y caja deben persistir de manera coherente; conciliar datos de prueba y muestra.                 |
| RNF-05 Recuperación   | Definir RPO/RTO, frecuencia y retención con el negocio; probar restauración antes de producción. Valores aún pendientes.                         |
| RNF-06 Compatibilidad | Probar navegadores y dispositivos que se usarán; el lector debe enviar entrada de teclado y Enter.                                               |
| RNF-07 Usabilidad     | Capacitar usuarios y validar tareas habituales de cajero/administrador con guiones UAT.                                                          |
| RNF-08 Escalabilidad  | Dimensionar por tiendas, usuarios concurrentes y transacciones reales; validar en pruebas de carga antes de crecer.                              |
| RNF-09 Privacidad     | Minimizar documentos personales, restringir acceso, definir retención y atender obligaciones legales aplicables.                                 |
| RNF-10 Mantenibilidad | Mantener documentación, migraciones, pruebas y scripts de lint/type-check/build del repositorio.                                                 |
| RNF-11 Observabilidad | Pulse registra métricas internas según configuración; métricas de servidor requieren proceso `pulse:check` y `/up` no reemplaza monitor externo. |
| RNF-12 Idioma/moneda  | Aplicación en español y contexto peruano; valores tributarios/moneda se confirman con configuración y asesoría responsable.                      |

### 5.5 Reglas de negocio

- Los datos operativos deben aislarse por `tienda_id`; usuarios no deben consultar ni modificar información de otra tienda.
- El rol `superadmin` administra tiendas de plataforma, `admin` administra módulos de su tienda y `cajero` opera POS/caja/devoluciones conforme a permisos vigentes.
- Un producto tiene código de barras único por tienda; puede localizarse por código de barras o SKU.
- El stock no se edita directamente como un campo ordinario: cambia mediante recepción de compra, venta, devolución, anulación o movimiento autorizado.
- Una compra marcada recibida procesa inventario una vez, crea movimiento `entrada_compra` y calcula costo promedio ponderado; una recepción ya procesada no debe duplicar stock.
- El POS exige caja abierta. Una venta pagada crea salida de inventario. La anulación repone stock según flujo y autorización implementados.
- Los métodos de pago documentados son efectivo, Yape, Plin y tarjeta; el efectivo no puede ser menor al total y genera vuelto. Los demás registran pago exacto.
- Sin DNI/RUC se puede usar “Consumidor final”. DNI debe tener ocho dígitos y RUC once; factura exige RUC y razón social. La guía describe exigencia de documento para boleta desde S/ 700; confirmar vigencia normativa antes de producción.
- Si se consulta RUC y no figura ACTIVO/HABIDO, se bloquea la factura conforme al flujo documentado.
- Una devolución no puede exceder la cantidad vendida pendiente y puede reingresar stock según el destino elegido. El reembolso en efectivo requiere la sesión abierta del cajero que registra la devolución y se descuenta del efectivo esperado de esa sesión; el reembolso digital queda pendiente hasta confirmación. La implementación actual no lo asocia necesariamente a la sesión de caja de la venta original, por lo que esta regla debe validarse con la empresa antes de producción.
- IGV y series de comprobantes son configurables; productos se documentan con precio incluido IGV para emisión vía Nubefact. Confirmar parámetros con contabilidad y normativa vigente.
- No se debe registrar un dato personal innecesario ni divulgar tokens de Nubefact/apisperu.

### 5.6 Casos de uso o historias de usuario

| ID    | Actor / historia                                                                                  | Resultado esperado                                                                                                                                        |
| ----- | ------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| CU-01 | Como administrador, quiero mantener productos y categorías para disponer de un catálogo correcto. | Catálogo de mi tienda guardado con validaciones de unicidad y permisos.                                                                                   |
| CU-02 | Como administrador, quiero registrar una compra recibida para actualizar stock y costo.           | Recepción y movimiento de inventario trazables, sin duplicación.                                                                                          |
| CU-03 | Como cajero, quiero abrir caja con efectivo inicial antes de atender.                             | Sesión abierta asociada al cajero y disponible para el POS.                                                                                               |
| CU-04 | Como cajero, quiero escanear/buscar productos y cobrar una venta.                                 | Venta guardada, pago/vuelto correctos y salida de stock asociada.                                                                                         |
| CU-05 | Como cajero, quiero consultar DNI/RUC si corresponde al comprobante.                              | Datos devueltos por proveedor disponible; fallos externos informados sin exponer token.                                                                   |
| CU-06 | Como cajero, quiero registrar devolución autorizada.                                              | Cantidad pendiente y destino de inventario validados; reembolso en efectivo asociado a una sesión abierta, o reembolso digital pendiente de confirmación. |
| CU-07 | Como cajero, quiero cerrar caja y comparar efectivo contado.                                      | Diferencia de efectivo registrada y pagos no efectivo separados.                                                                                          |
| CU-08 | Como administrador, quiero consultar reportes de mi tienda.                                       | Indicadores y exportaciones limitados al periodo/tienda autorizados.                                                                                      |
| CU-09 | Como superadmin, quiero administrar tiendas y monitorear la plataforma.                           | Gestión de tiendas y acceso a Pulse restringidos a ese rol.                                                                                               |

```mermaid
flowchart LR
    Admin[Administrador] --> Cat[Catálogo / Compras / Inventario]
    Cajero[Cajero] --> Caja[Abrir caja]
    Caja --> POS[Punto de venta]
    POS --> Venta[Venta y pago]
    Venta --> Kardex[Movimiento de inventario]
    Venta --> Doc[Comprobante opcional]
    Venta --> Devol[Devolución]
    Admin --> Reportes[Reportes]
    Super[Superadmin] --> Tienda[Administración de tiendas]
```

### 5.7 Matriz de trazabilidad de requisitos

| Requisito              | Módulo / referencia               | Verificación de aceptación                                                                                                           |
| ---------------------- | --------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| RF-01, RF-03           | Fortify, Gates y rutas protegidas | Invitado/rol no autorizado recibe denegación; rol permitido completa tarea.                                                          |
| RF-02                  | Administración de tiendas         | Superadmin crea/gestiona tienda; rol de tienda no administra plataforma.                                                             |
| RF-04                  | Categorías y productos            | CRUD, unicidad de código por tienda y prueba cruzada entre tiendas.                                                                  |
| RF-05, RF-06           | Compras e inventario              | Compra pendiente no modifica stock; recibida genera movimiento una sola vez.                                                         |
| RF-07                  | Inventario/kardex                 | Entrada/salida refleja dirección, cantidad, motivo y tienda.                                                                         |
| RF-08, RF-09, RF-10    | POS y caja                        | Escaneo, caja obligatoria, cálculo de vuelto y medios de pago probados.                                                              |
| RF-11                  | Ventas/anulación                  | Stock baja al pagar y se repone en anulación aprobada.                                                                               |
| RF-12, RF-13           | Clientes, documento, Nubefact     | Escenarios DNI/RUC y comprobante con sandbox/credenciales de prueba.                                                                 |
| RF-14                  | Devoluciones                      | Límites de cantidad, destino de stock, requisito y asociación de sesión para efectivo, y confirmación de reembolso digital probados. |
| RF-15                  | Caja/arqueo                       | Inicial, esperado, contado y diferencia calculados y guardados.                                                                      |
| RF-16, RF-17           | Dashboard/reportes                | Periodo y tienda correctos; exportaciones legibles y autorizadas.                                                                    |
| RF-18                  | Usuarios/tienda                   | Administración dentro del ámbito autorizado.                                                                                         |
| RF-19, RNF-02, RNF-11  | Pulse y `/up`                     | Acceso restringido, `pulse:check` observado y monitor externo configurado.                                                           |
| RNF-01, RNF-04, RNF-05 | Infraestructura y base de datos   | Revisión de seguridad, consistencia y prueba documentada de restauración.                                                            |

La matriz de ejecución final incluirá identificador de caso, ambiente, datos de prueba, resultado, evidencia, defecto relacionado y responsable de aprobación.

## CAPÍTULO VI. DISEÑO DE LA SOLUCIÓN

### 6.1 Arquitectura tecnológica

#### Infraestructura

La aplicación se ejecuta en servidor compatible con PHP/Laravel y sirve recursos web compilados. Para producción se requiere definir servidor/aplicación, almacenamiento persistente, base de datos, TLS, respaldos, gestión de secretos, registros y monitor. No hay una topología productiva especificada en el repositorio.

#### Redes

Los usuarios acceden por navegador mediante HTTPS. El servidor necesita conectividad saliente a los servicios externos que se habiliten (Nubefact, apisperu, correo, almacenamiento S3 y repositorios/actualizaciones según la operación). Restringir administración por red o VPN si el modelo de riesgo lo requiere; puertos, firewall y reglas son decisiones del proveedor de infraestructura.

#### Servidores

Separar ambientes de desarrollo/pruebas y producción; no usar base productiva para pruebas. Elegir motor productivo, dimensionamiento, trabajadores de cola y supervisor de procesos según carga. Pulse puede almacenar métricas en la base de datos y necesita `php artisan pulse:check` persistente para datos de servidor; proceso y reinicio deben quedar supervisados.

#### Nube

El almacenamiento de medios puede usar disco `public` o S3 mediante `MEDIA_DISK`; el repositorio no requiere CloudFront. La elección de nube/proveedor no está tomada. Evaluar costos, región, residencia/transferencia de datos, cifrado, disponibilidad, respaldos y salida del proveedor antes de contratar.

#### Seguridad

- Autenticación y funciones de seguridad de Laravel Fortify según configuración (incluye verificación, recuperación y opciones de 2FA/passkeys documentadas).
- Autorización en servidor con Gates/policies y middleware; ocultar un botón no es control suficiente.
- Aislamiento por `tienda_id`, trait `BelongsToTenant` y middleware de tienda en rutas operativas.
- Secretos solo en configuración protegida del entorno; no incluir `.env`, tokens ni datos reales en repositorio.
- HTTPS, acceso mínimo, rotación de credenciales, actualización controlada y auditoría de usuarios en producción.
- Política de conservación y acceso a información personal, pruebas de restauración y respuesta ante incidentes aprobadas antes de go-live.

### 6.2 Arquitectura del sistema

#### Cliente–Servidor

Cliente web (navegador) → servidor Laravel (rutas, middleware, validación, controladores/servicios) → Eloquent/base de datos y almacenamiento → respuestas Inertia y páginas Vue. La aplicación es principalmente un monolito web modular; no hay evidencia de arquitectura de microservicios.

#### Web

Laravel define las rutas y procesa solicitudes; Inertia conecta las respuestas del servidor con páginas Vue 3/TypeScript en `resources/js/pages`. Tailwind CSS 4, componentes reutilizables y Vite Plus forman parte del frontend descrito. El cliente no sustituye la autorización del servidor.

#### Microservicios

No se identifican microservicios independientes en la arquitectura actual. La división principal está en módulos Laravel, servicios de negocio y páginas frontend dentro de la aplicación.

#### APIs

El enrutamiento operativo se realiza con rutas Laravel web e Inertia, no con una API REST versionada separada. Integraciones salientes opcionales: Nubefact para comprobantes y apisperu para consultas DNI/RUC. Endpoint interno documentado: `POST /documento/consultar`, limitado por usuario y con caché según la guía funcional. La disponibilidad de cada proveedor es externa.

```mermaid
flowchart LR
    Browser[Navegador Vue / Inertia] -->|HTTPS| Laravel[Laravel: rutas, validación, permisos]
    Laravel --> Models[Eloquent / servicios]
    Models --> DB[(SQLite o MySQL configurado)]
    Laravel --> Files[Almacenamiento de medios]
    Laravel -. opcional .-> Nubefact[Nubefact]
    Laravel -. opcional .-> Api[apisperu]
    Laravel --> Pulse[Laravel Pulse / base de datos]
    Monitor[Monitor externo] -->|GET /up| Laravel
```

### 6.3 Diseño de base de datos

#### Modelo conceptual

Una plataforma administra tiendas; una tienda tiene usuarios, catálogo, clientes, proveedores, compras, ventas, sesiones de caja y movimientos. Categorías agrupan productos. Compras y ventas contienen detalles; las devoluciones se relacionan con ventas y sus detalles. Los movimientos de inventario reflejan cambios y pueden referenciar la transacción que los originó.

#### Modelo lógico

Entidades documentadas: `tiendas`, `users`, `categorias`, `productos`, `clientes`, `proveedores`, `compras`, `detalle_compras`, `ventas`, `detalle_ventas`, `devoluciones`, `detalle_devoluciones`, `sesiones_caja` y `movimientos_inventario`. Entre los campos identificados están `tienda_id`, `rol`, `codigo_barras`, `stock`, `stock_minimo`, `metodo_pago`, `estado`, `tipo_comprobante`, `subtotal`, `igv`, `total`, `monto_pagado`, `monto_esperado_efectivo`, `diferencia`, `tipo`, `direccion` y referencias de origen. Consultar migraciones instaladas para el detalle físico antes de modificar estructura.

```mermaid
erDiagram
    TIENDAS ||--o{ USERS : tiene
    TIENDAS ||--o{ PRODUCTOS : tiene
    TIENDAS ||--o{ VENTAS : tiene
    TIENDAS ||--o{ COMPRAS : tiene
    TIENDAS ||--o{ SESIONES_CAJA : tiene
    CATEGORIAS ||--o{ PRODUCTOS : agrupa
    VENTAS ||--o{ DETALLE_VENTAS : contiene
    COMPRAS ||--o{ DETALLE_COMPRAS : contiene
    VENTAS ||--o{ DEVOLUCIONES : origina
    DEVOLUCIONES ||--o{ DETALLE_DEVOLUCIONES : contiene
    PRODUCTOS ||--o{ MOVIMIENTOS_INVENTARIO : registra
```

#### Modelo físico

La base se gestiona mediante migraciones Laravel. `.env.example` usa SQLite como valor inicial y `config/database.php` ofrece MySQL. `phpunit.xml` configura MySQL y una base de pruebas llamada `minimarket_testing`; crear y aislar esa base antes de ejecutar pruebas. Índices, claves foráneas, restricciones, tipos y motor efectivo deben comprobarse en las migraciones/configuración del ambiente de implantación; este informe no inventa un diagrama físico detallado no verificado.

### 6.4 Diseño UML

#### Casos de uso

Actores principales: superadmin (administra tiendas y observabilidad), admin (gestiona operación de su tienda), cajero (POS, caja y devoluciones), servicios externos (Nubefact/apisperu) cuando estén configurados.

#### Clases

Clases de dominio documentadas incluyen `Tienda`, `User`, `Categoria`, `Producto`, `Cliente`, `Proveedor`, `Compra`, `Venta`, `Devolucion`, `SesionCaja` y `MovimientoInventario`, con servicios para caja, inventario, documentos, medios, Pulse y Nubefact. Las relaciones detalladas se encuentran en modelos y migraciones; no se debe deducir una cardinalidad adicional sin verificarlas.

#### Secuencia

Secuencia de venta: cajero abre caja → POS carga/busca productos → cajero define pago/documento → servidor valida permisos/datos → registra venta y detalles → crea salida de inventario → solicita comprobante a Nubefact si aplica → muestra resultado. El servicio externo puede aceptar, rechazar o no responder; la aplicación documenta estado y permite reintento conforme a sus reglas.

#### Actividad

La recepción solo incrementa stock cuando queda en estado recibida y no fue procesada; el flujo de venta exige caja abierta; la devolución verifica cantidades pendientes y define si el producto vuelve a stock. Diagramas de actividad específicos pueden elaborarse si la empresa necesita especificar excepciones de cada proceso.

#### Componentes

Rutas Laravel → middleware/autorización → Form Requests → controladores → servicios → modelos Eloquent → base de datos/almacenamiento; Inertia entrega páginas Vue. Pulse observa la aplicación. Nubefact/apisperu son integraciones externas opcionales.

#### Despliegue

El despliegue lógico propuesto contempla navegador, servidor web/aplicación Laravel, base de datos, disco de medios y proceso persistente Pulse; monitor externo consulta `/up`. Proveedor, redundancia, red y regiones se definirán en el diseño de infraestructura aprobado.

### 6.5 Diseño de interfaces

#### Wireframes

No se encontraron wireframes de la empresa cliente dentro de la documentación revisada. Las pantallas existentes por módulo se encuentran en `resources/js/pages`. Antes de producción, revisar tareas críticas en las resoluciones/dispositivos reales: dashboard, catálogo, compra, inventario, POS, caja, devoluciones, reportes y configuración.

#### Mockups

No hay mockups de implantación aprobados para una marca o empresa específica. No asumir colores, logotipos o personalizaciones. Cualquier ajuste visual o de accesibilidad debe registrarse y aprobarse como requisito/cambio.

#### UX/UI

La guía funcional describe el POS con catálogo, carrito flotante, total visible, escaneo con autofocus y tecla F2 para volver al campo; el lector USB/Bluetooth opera como teclado y envía Enter. Validar legibilidad, mensajes de error, prevención de doble operación, flujo de teclado y uso en caja durante UAT. El feedback de los usuarios piloto determinará ajustes priorizados.

## CAPÍTULO VII. IMPLEMENTACIÓN DE LA SOLUCIÓN

### 7.1 Preparación del ambiente

#### Desarrollo

Preparar entorno local con PHP compatible con `^8.3`, Composer 2, Node.js/npm y SQLite o MySQL según configuración. Desde la raíz del proyecto, el inicio documentado incluye `composer install`, copiar `.env.example` a `.env` si no existe, generar `APP_KEY`, ejecutar migraciones/seeders en base desechable, enlazar almacenamiento, instalar paquetes npm y compilar frontend. No usar credenciales de demostración en producción.

#### Pruebas

Mantener base aislada para pruebas; `phpunit.xml` apunta a MySQL `minimarket_testing`. Ejecutar `php artisan test`, `composer run lint:check`, `npm run check`, `npm run types:check` y `npm run build` según alcance. El éxito de esos comandos debe registrarse en el ciclo de entrega; este informe no afirma que se hayan ejecutado para la implantación del cliente.

#### Producción

Definir ambiente separado, dominio/HTTPS, secretos, motor y credenciales de producción, almacenamiento, correo, logging, sesiones/caché/colas, respaldos, monitor y roles de administración. Desactivar depuración, restringir accesos, verificar almacenamiento de medios y ejecutar smoke tests. Usar migraciones incrementales con respaldo previo; nunca ejecutar comandos destructivos de refresco de base en producción.

### 7.2 Configuración de infraestructura

1. Aprobar proveedor, región, tamaño, motor y disponibilidad esperada.
2. Configurar DNS/TLS, acceso de administración y firewall conforme a política de TI.
3. Configurar base y usuario de mínimo privilegio; usar secretos protegidos para `APP_KEY` y credenciales.
4. Configurar disco de medios: `MEDIA_DISK=public` con `php artisan storage:link`, o S3 con credenciales y bucket aprobados. `MEDIA_DISK` controla imágenes; `FILESYSTEM_DISK` no lo reemplaza.
5. Configurar Nubefact/apisperu solamente si el servicio está contratado y se probará con credenciales apropiadas. No documentar tokens.
6. Configurar correo real si se necesitan notificaciones; en local, la plantilla utiliza mailer de log.
7. Habilitar Pulse según política de privacidad; operar `php artisan pulse:check` como proceso supervisado y configurar monitor externo para `/up`.
8. Ensayar backup y restauración en ambiente aislado; guardar evidencia y confirmar RPO/RTO con el patrocinador.

Los valores particulares se administran en `.env` y se describen en `docs/CONFIGURACION.md`; los valores vacíos o de ejemplo deben sustituirse antes de producción.

### 7.3 Desarrollo o parametrización

El alcance del sistema existente incluye parametrización y uso de: tiendas y roles; catálogo y códigos de barras; compras y recepción; movimientos/kardex; POS y pagos; caja/arqueo; clientes y documentos; devoluciones; reportes/exportaciones; y configuración de integraciones. La implantación debe preferir configuración y procedimientos antes que modificar código. Las brechas que requieran desarrollo pasan por gestión de cambios, estimación, pruebas y aprobación.

### 7.4 Integración con otros sistemas

| Integración     | Propósito                                                            | Requisito / control                                                                            |
| --------------- | -------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| Nubefact        | Emisión opcional de boletas/facturas y consulta de respuesta/enlaces | Cuenta y series válidas, `NUBEFACT_RUTA`, `NUBEFACT_TOKEN`, conectividad y pruebas autorizadas |
| apisperu        | Consulta opcional de DNI/RUC desde backend                           | Token válido; límite/caché descritos; informar fallas del proveedor                            |
| S3              | Almacenamiento opcional de imágenes                                  | Bucket y credenciales; probar acceso y recuperación; no se requiere CloudFront                 |
| Correo          | Envío si la organización lo habilita                                 | SMTP/servicio y remitente configurados; plantilla local usa log                                |
| Monitor externo | Disponibilidad general                                               | Consultar `/up`; Pulse interno no sustituye esta comprobación                                  |

No se presume integración con sistemas contables, ERP, pagos, balanzas u otros; requieren análisis y aprobación específica.

### 7.5 Migración de datos

No se encontró evidencia de una migración desde el sistema previo de una empresa ni de un proceso de importación general soportado. Antes de migrar, identificar fuentes, propietario, campos, volumen, calidad, duplicados, documentos personales y derechos de uso. Definir mapeo a productos, proveedores, clientes, compras, saldos y usuarios; limpiar y aprobar datos; hacer ensayo en ambiente no productivo; conciliar totales/registros; obtener aceptación del responsable; respaldar fuente y resultado. Si no existe cargador compatible, estimar y aprobar una herramienta o carga manual controlada como cambio separado.

No cargar historiales completos por defecto: acordar periodo y necesidad con el negocio. Mantener cadena de custodia y no transportar datos reales por canales no autorizados.

### 7.6 Pruebas

#### Unitarias

Ejecutar pruebas unitarias existentes de cálculos y reglas de negocio relevantes. Confirmar nombre/cobertura en `tests/Unit` y registrar resultado por versión.

#### Integración

Verificar interacciones de rutas, permisos, base de datos, servicios de inventario/caja y respuestas simuladas o sandbox de integraciones externas. No invocar servicios productivos con datos reales durante una prueba sin autorización.

#### Funcionales

Probar catálogo, compra pendiente/recibida, procesamiento único de recepción, kardex, POS, métodos de pago/vuelto, caja, anulación, devolución con reembolso en efectivo y digital, reportes, exportaciones y administración de tiendas.

#### Rendimiento

No hay resultados de carga productiva aportados. Diseñar prueba con concurrencia y volumen esperados, datos no personales, límite externo y criterios aprobados; medir tiempos, errores y recursos antes de escalar.

#### Seguridad

Probar acceso por roles, aislamiento de tiendas, validaciones de servidor, manejo de secretos, TLS y restauración. Una prueba automatizada del repositorio no reemplaza evaluación independiente si el riesgo o contrato la exige.

#### Aceptación del usuario (UAT)

Administrador y cajeros ejecutan guiones de trabajo con ambiente y datos de prueba acordados. Aceptación requiere casos críticos aprobados, cero incidentes críticos abiertos, conciliación de datos iniciales y firmas del patrocinador/responsable. Guardar evidencia, versión y observaciones.

## CAPÍTULO VIII. GESTIÓN DEL CAMBIO ORGANIZACIONAL

### 8.1 Estrategia de gestión del cambio

Involucrar a usuarios desde el levantamiento; explicar qué cambia y qué no; nombrar referentes por tienda/turno; realizar demostraciones, entrenamiento práctico y piloto; recoger dificultades; publicar procedimientos; ofrecer canal de soporte. El cambio se evaluará con adopción, incidencias, conciliación y satisfacción, evitando imponer corte sin preparación.

### 8.2 Capacitación

#### Usuarios finales

Capacitar cajeros en inicio de sesión, caja, búsqueda/escaneo, carrito, pagos, comprobantes, errores, devoluciones permitidas y cierre; practicar escenarios de contingencia. Validar competencia con una lista de tareas y ejercicios en ambiente de prueba.

#### Administradores

Capacitar en productos/categorías, proveedores, compras y recepción, inventario/kardex, clientes, usuarios, tienda, reportes, exportaciones, revisión de caja, permisos y escalamiento. Incluir calidad de datos y tratamiento de información personal.

#### Personal de soporte

Capacitar al personal técnico en despliegue, configuración segura, logs, monitoreo Pulse, `/up`, respaldos/restauración, reinicio de procesos, integraciones, escalamiento y recuperación. Asegurar acceso administrativo individual y documentado.

### 8.3 Gestión de la resistencia al cambio

Identificar preocupaciones mediante entrevistas y observación del piloto; distinguir problemas de capacitación, interfaz, conectividad o proceso; responder con demostración y soporte; priorizar correcciones por impacto; acordar fecha de corte y mantener registros de contingencia. No usar cuentas compartidas para resolver problemas de acceso. Escalar al patrocinador resistencias que bloqueen el proceso o invaliden criterios de aceptación.

### 8.4 Plan de comunicación

| Momento             | Audiencia             | Mensaje / canal                                             | Responsable              |
| ------------------- | --------------------- | ----------------------------------------------------------- | ------------------------ |
| Inicio              | Toda persona afectada | Objetivo, alcance, fechas, responsables; reunión y resumen  | Patrocinador / director  |
| Antes de UAT        | Usuarios clave        | Guiones, datos de prueba, criterios y canal de defectos     | QA / administrador       |
| Antes de despliegue | Usuarios de tienda    | Ventana, pasos, contingencia, contactos y corte de datos    | Director / administrador |
| Durante piloto      | Equipo de tienda      | Estado, incidencias y avisos operativos en canal autorizado | Soporte                  |
| Cierre              | Gerencia y usuarios   | Resultados, pendientes, aceptación y soporte posterior      | Director                 |

## CAPÍTULO IX. PUESTA EN PRODUCCIÓN

### 9.1 Plan de despliegue

1. Aprobar checklist de go-live, alcance, ventana, responsables y contactos.
2. Confirmar UAT, permisos, catálogo y saldos iniciales conciliados; respaldar base y archivos.
3. Desplegar versión aprobada, instalar dependencias de forma reproducible, ejecutar migraciones no destructivas y limpiar/cargar configuración cacheada según procedimiento.
4. Confirmar HTTPS, almacenamiento, conexión a base, correo e integraciones habilitadas; validar `pulse:check` y monitor `/up`.
5. Ejecutar smoke test: inicio de sesión por rol, lectura de tienda, venta de prueba autorizada según procedimiento, stock/kardex y caja. No generar comprobantes reales ni transacciones no autorizadas.
6. Autorizar entrada de usuarios, mantener soporte reforzado y registrar toda incidencia.
7. Revisar métricas diarias durante estabilización y documentar aceptación o plan de corrección.

### 9.2 Plan de contingencia

- Si la aplicación no está disponible, el responsable decide detener ventas en sistema y activar el procedimiento manual interno aprobado; registrar transacciones con identificador temporal y reconciliarlas después para evitar duplicados.
- Si falla Nubefact/apisperu, no asumir que el comprobante se emitió; comprobar estado antes de reintentar y seguir la contingencia tributaria autorizada.
- Si hay discrepancia de stock/caja, detener ajustes no controlados, preservar evidencia, verificar movimientos/ventas y escalar a administrador.
- Si se sospecha exposición de credenciales/datos, revocar/rotar secretos, preservar logs, limitar acceso y activar respuesta a incidentes y notificaciones aplicables.
- Mantener contactos de infraestructura, negocio y proveedores en runbook operativo separado y accesible a personal autorizado.

### 9.3 Plan de reversión

Autorizar reversión si existe pérdida de integridad, fallo crítico persistente, vulnerabilidad severa o imposibilidad de operar, según decisión del patrocinador y líder técnico. Detener nuevas operaciones; capturar estado y logs; restaurar versión anterior compatible y respaldo probado; validar integridad; conciliar transacciones ocurridas durante la ventana; comunicar la contingencia. No revertir una migración de base de datos con comandos destructivos sin plan ensayado. Criterios y duración máxima se acordarán con RPO/RTO antes de producción.

### 9.4 Monitoreo inicial

Durante el periodo inicial acordado (propuesta: dos semanas), revisar diariamente disponibilidad, errores 5xx, solicitudes lentas, consultas, colas, jobs, almacenamiento, disco, procesos Pulse y reportes de incidencias. Pulse guarda métricas internas según configuración y tiene retención predeterminada documentada de siete días; un monitor externo debe consultar `/up`. Validar que el proceso persistente `pulse:check` funciona en el servidor final; no depender del resultado obtenido en Windows local.

### 9.5 Mesa de ayuda

Definir canal, horario, responsables, severidades, tiempos de primera respuesta/resolución, escalamiento y comunicación antes del go-live. Niveles propuestos:

| Severidad  | Ejemplo                                                               | Atención propuesta                                                       |
| ---------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------ |
| P1 crítica | Sistema caído en toda la operación o incidente de seguridad/datos     | Contacto inmediato al responsable; priorizar recuperación y comunicación |
| P2 alta    | Flujo principal bloqueado para una tienda o inconsistencia importante | Asignación prioritaria y alternativa operativa aprobada                  |
| P3 media   | Función secundaria degradada con alternativa disponible               | Programar diagnóstico/corrección en horario acordado                     |
| P4 baja    | Consulta, mejora visual o solicitud no urgente                        | Registrar y evaluar en backlog/cambio                                    |

Los tiempos concretos y cobertura deben acordarse por contrato; esta tabla no representa un SLA existente.

## CAPÍTULO X. MONITOREO Y CONTROL

### 10.1 Seguimiento del cronograma

Comparar cada semana avance real contra hitos aprobados; registrar porcentaje, retrasos, dependencias, causa, responsable y plan de recuperación. Escalar variaciones que excedan tolerancias fijadas en el acta. Revisar ruta crítica ante cambios en datos, credenciales, pruebas o infraestructura.

### 10.2 Control de costos

Registrar costo presupuestado, comprometido y real por EDT; actualizar pronóstico y reserva; guardar comprobantes y cotizaciones; investigar variaciones y solicitar aprobación antes de superar línea base. No se puede reportar variación numérica mientras presupuesto y tarifas estén pendientes.

### 10.3 Control del alcance

Mantener requisitos versionados y matriz de trazabilidad; verificar entregables contra criterios; registrar solicitudes de cambio y su decisión; evitar incorporar trabajo verbal/no estimado a la línea base. El director informa impactos y el patrocinador aprueba cambios mayores.

### 10.4 Control de calidad

Revisar resultados automatizados, casos manuales, defectos por severidad, datos conciliados y aprobación UAT; identificar causa y corregir antes de avanzar. Conservar evidencia de versión, ambiente, fecha, ejecutor y resultado. Revisar arquitectura y controles de seguridad según riesgo.

### 10.5 Seguimiento de riesgos

Actualizar semanalmente probabilidad, impacto, tendencia, propietario, respuesta y fecha; abrir riesgos nuevos, cerrar los mitigados con evidencia y activar escalamiento cuando se materialicen. Revisar particularmente restauración, datos, permisos, dependencia de proveedores y adopción.

### 10.6 Gestión de incidencias

Registrar identificador, hora, módulo, tienda afectada, severidad, impacto, versión, evidencia sin secretos/datos innecesarios, responsable, diagnóstico, solución temporal, causa y cierre. Separar incidencia de solicitud de cambio. Confirmar con el usuario y actualizar guía/procedimiento cuando se repita.

### 10.7 Indicadores (KPIs)

Las fórmulas son definiciones propuestas. Metas y SLA se confirman con el patrocinador; la documentación actual no aporta histórico de operación real.

| KPI                          | Cálculo / observación                                          | Meta inicial / fuente                                |
| ---------------------------- | -------------------------------------------------------------- | ---------------------------------------------------- |
| Cumplimiento del cronograma  | Hitos completados a tiempo / hitos planificados                | ≥ 90 % propuesta; actas y tablero semanal            |
| Variación del costo          | (Costo real − costo planificado) / costo planificado × 100     | Tolerancia a aprobar; control mensual                |
| Disponibilidad del sistema   | Tiempo disponible / tiempo acordado × 100                      | 99,5 % meta propuesta; monitor externo `/up`         |
| Tiempo promedio de respuesta | Media y percentil 95 en rutas críticas                         | Meta propuesta p95 ≤ 2,5 s, medir con carga acordada |
| Número de incidencias        | Conteo por severidad y periodo                                 | Tendencia decreciente; mesa de ayuda semanal         |
| Cumplimiento de SLA          | Casos dentro de los tiempos contratados / total                | Definir después del contrato                         |
| Satisfacción del usuario     | Promedio de encuesta, escala 1–5                               | ≥ 4 propuesta; final de piloto/mes                   |
| Porcentaje de adopción       | Transacciones realizadas en sistema / transacciones observadas | ≥ 95 % propuesta tras estabilización                 |

También se recomienda monitorear diferencia de inventario y porcentaje de cierres con diferencia explicada, aunque no figuren como KPI explícito del esquema, porque reflejan el objetivo operativo del proyecto.

## CAPÍTULO XI. CIERRE DEL PROYECTO

### 11.1 Validación de entregables

El director verifica que cada entregable del alcance aprobado tenga responsable, versión, evidencia y aceptación; que los casos críticos hayan pasado; que las incidencias bloqueantes estén cerradas o formalmente aceptadas; que datos/stock/caja hayan sido conciliados; y que el equipo operativo disponga de procedimientos, usuarios y soporte. Pendientes deben tener dueño, fecha y aceptación explícita del patrocinador.

### 11.2 Acta de aceptación

La aceptación debe documentar: nombre del proyecto y versión; alcance entregado; ambiente/fecha; resultados de UAT y KPIs; incidencias abiertas y su plan; entregables transferidos; limitaciones conocidas; aprobación o rechazo motivado; firmas de patrocinador, responsable operativo, director y responsable técnico. El informe no sustituye esa acta ni presume que exista.

### 11.3 Transferencia operativa

Transferir al responsable designado inventario de componentes/servicios, procedimiento de despliegue y cambios, usuarios y permisos (sin contraseñas en documentos), contactos de proveedores, monitoreo, backup/restauración, gestión de incidentes, escalamiento y calendario de mantenimiento. Confirmar accesos nominativos, entrenamiento, propietario de datos y responsabilidad de revisión periódica.

### 11.4 Documentación final

La transferencia debe incluir o completar los siguientes materiales:

- **Manual de usuario:** procedimientos por rol para POS, caja, catálogo, compras, inventario, devoluciones y reportes. La guía funcional existente `docs/GUIA_LOGICA_SISTEMA.md` sirve de referencia, pero debe complementarse con capturas y procedimientos específicos de la empresa.
- **Manual técnico:** arquitectura, requisitos, configuración, despliegue, rutas relevantes, integraciones y verificaciones. Referencias existentes: `docs/ARCHITECTURE.md`, `docs/CONFIGURACION.md`, `docs/QUICK_START.md` y `docs/CONTRIBUTING.md`.
- **Manual de administración:** gestión de tiendas/usuarios, permisos, configuración, manejo de catálogo, monitoreo, incidencias y operación de servicios externos.
- **Manual de respaldo y recuperación:** alcance y frecuencia de copias, cifrado/retención, responsables, restauración probada, RPO/RTO, contingencia y contactos. Estos valores deben definirse antes de producción.
- **Evidencias del proyecto:** requisitos aprobados, actas, pruebas y UAT, inventario de integraciones, conciliación de datos, riesgos, registro de cambios y aceptación.

**Fuentes técnicas revisadas:** `informe/ESQUEMA DE UN PROYECTO DE TECNOLOGÍAS DE INFORMACIÓN PARA UNA EMPRESA (1).md`, `docs/ARCHITECTURE.md`, `README.md`, `docs/QUICK_START.md`, `docs/GUIA_LOGICA_SISTEMA.md`, `docs/CONFIGURACION.md`, `docs/README.md` y `docs/CONTRIBUTING.md`. Consultar el código y la configuración vigentes antes de cada despliegue, porque la implementación puede cambiar después de la fecha de este informe.
