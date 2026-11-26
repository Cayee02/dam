# ADR-0004 — Roles simples mediante enum y Gates

- Estado: Aprobado
- Fecha: 2026-11-26
- Relacionado: Fase 01, `docs/ROLES_PERMISSIONS.md`

## Contexto

El MVP necesita roles comprensibles y permisos validados en servidor. Un sistema de roles y permisos totalmente configurable agrega tablas, pantallas y complejidad antes de validar la operación diaria. La documentación permite una solución equivalente simple.

## Decisión

Los roles iniciales se representan con un enum fijo en el código:

- `admin` — Administrador
- `manager` — Gerente (opcional)
- `cashier` — Cajero
- `waiter` — Mozo
- `kitchen` — Cocina

Los permisos se implementan con Gates de Laravel. La interfaz oculta acciones no permitidas, pero la autorización real se valida siempre en servidor.

La gestión de usuarios permite asignar uno de estos roles. No se crea un editor de permisos por rol en la Fase 01.

## Motivo

- Menos tablas y consultas para el MVP.
- Roles estables, fáciles de auditar y probar.
- Evita que un administrador rompa permisos críticos por accidente.
- Se puede migrar a una tabla `roles`/`permissions` si el producto realmente lo necesita.

## Consecuencias

- Agregar un rol nuevo requiere un cambio de código y una migración de datos.
- Los permisos especiales (descuentos, anulaciones, devoluciones) se controlan con Gates y configuración de la instalación cuando corresponda.
- Las pruebas deben cubrir cada rol y cada acción sensible.
- No se aceptan permisos enviados desde el navegador.
