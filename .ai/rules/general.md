---
paths:
    - '**'
---

# General

## Autenticación Git siempre interactiva

Nunca guardar tokens, contraseñas ni credenciales de Git/GitHub en la configuración global, archivos o helpers persistentes. Si una operación requiere autenticación, usar el flujo interactivo que abre una ventana del navegador y dejar que el usuario la complete; no usar tokens silenciosos ni `--with-token`.
