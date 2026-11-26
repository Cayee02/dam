# Roles y permisos

Mantener un esquema simple y entendible. Los permisos pueden ajustarse en el panel, pero no crear decenas de roles por defecto.

| Acción | Administrador | Cajero | Mozo | Cocina | Gerente |
|---|---:|---:|---:|---:|---:|
| Configuración general | Sí | No | No | No | Lectura |
| Usuarios y permisos | Sí | No | No | No | No |
| Productos y precios | Sí | No | No | No | Lectura |
| Abrir mesa y pedido | Sí | Sí* | Sí | No | Sí |
| Enviar comanda | Sí | Sí* | Sí | No | Sí |
| Ver cocina | Sí | No | Estado | Sí | Sí |
| Precuenta | Sí | Sí | Solicitar | No | Sí |
| Cobrar | Sí | Sí | No | No | Sí |
| Devolución/anulación | Sí | Según permiso | Solicitar | No | Según permiso |
| Cerrar caja | Sí | Sí | No | No | Sí |
| Reportes | Sí | Caja | Propios/limitado | No | Sí |

*El restaurante puede deshabilitar acciones opcionales para Cajero desde configuración.

Toda acción sensible debe validarse en servidor. La interfaz puede ocultar botones, pero eso no sustituye autorización.

## Implementación Fase 01

- Los roles se representan con el enum `App\Enums\UserRole` y se guardan en `users.role`.
- Los permisos se validan con Gates de Laravel; no se confía en el rol enviado por el navegador.
- El administrador puede crear, editar, activar y desactivar usuarios, pero no puede desactivarse a sí mismo ni dejar la instalación sin un administrador activo.
- Un usuario inactivo no puede iniciar sesión y su sesión debe invalidarse.
- La configuración de permisos por rol personalizados queda fuera del MVP; si se necesita, se evaluará una tabla `roles`/`permissions` en una fase posterior.
