# Máquinas de estado — Leo Restaurant

Este documento fija los estados mínimos y las transiciones permitidas. El objetivo es evitar estados inventados en controladores o componentes y mantener la operación auditable.

Implementación actual: Fase 03 usa `open`, `bill_requested` y `closed` para sesiones; `open` para pedidos; y `draft` para líneas. Los estados de cocina, pago y devolución se activan en fases posteriores.

Convenciones:

- Los estados se guardan como enums estables en código, no como textos dispersos.
- Las transiciones sensibles se ejecutan en servidor, dentro de una transacción cuando afectan dinero, stock o cocina.
- Las transiciones destructivas requieren permiso y motivo.
- Los registros enviados o pagados no se eliminan físicamente.
- Cada transición relevante genera un evento y, si corresponde, una entrada de auditoría.
- Las fechas se guardan en UTC y se presentan según la zona horaria de la instalación.

## 1. Mesa (`dining_tables.status`)

| Estado | Significado |
|---|---|
| `free` | Mesa libre, sin sesión activa. |
| `occupied` | Mesa con sesión abierta. |
| `bill_requested` | La mesa pidió la precuenta; la sesión sigue abierta. |
| `inactive` | Mesa fuera de servicio o deshabilitada por el administrador. |

Transiciones:

- `free` → `occupied`: abrir sesión con cantidad de ocupantes.
- `occupied` → `bill_requested`: solicitar precuenta.
- `bill_requested` → `occupied`: cancelar la solicitud de precuenta o agregar artículos con permiso.
- `occupied` / `bill_requested` → `free`: cerrar la sesión con saldo cero y sin líneas pendientes.
- `free` ↔ `inactive`: administración de mesas.
- `occupied` / `bill_requested` → `inactive`: no permitido; primero debe cerrarse la sesión.

Reglas:

- Solo puede existir una sesión activa por mesa.
- La capacidad de la mesa es una referencia. Si los ocupantes superan la capacidad, se muestra una advertencia y se permite continuar con confirmación auditada; el restaurante puede agregar sillas.
- Mover o unir mesas requiere confirmación y auditoría.

## 2. Sesión de mesa (`table_sessions.status`)

| Estado | Significado |
|---|---|
| `open` | Clientes sentados; se pueden agregar pedidos. |
| `bill_requested` | Se solicitó la precuenta; se recomienda no agregar artículos sin confirmación. |
| `closed` | Sesión cerrada y mesa liberada. Estado final. |
| `cancelled` | Sesión anulada por error antes de confirmar consumo. Estado final. |

Transiciones:

- `open` → `bill_requested`.
- `bill_requested` → `open` (con permiso).
- `open` / `bill_requested` → `closed`: saldo cero, pagos conciliados y sin artículos en preparación pendientes de resolver.
- `open` → `cancelled`: solo si no hay pagos confirmados ni artículos enviados a cocina; requiere permiso y motivo.
- `closed` y `cancelled` son finales; no se reabren. Si hay un error, se crea una nueva sesión y se audita.

Campos mínimos: `opened_at`, `opened_by`, `guest_count`, `closed_at`, `closed_by`, `notes`.

## 3. Pedido (`orders.status`)

| Estado | Significado |
|---|---|
| `open` | Pedido activo; admite líneas y pagos. |
| `paid` | Saldo cero; pendiente de cierre de la sesión/mesa. |
| `closed` | Pedido cerrado. Estado final. |
| `cancelled` | Pedido anulado sin consumo cobrado. Estado final. |

Transiciones:

- `open` → `paid`: suma de pagos confirmados cubre el total y no hay devoluciones pendientes.
- `paid` → `open`: solo si se revierte un pago antes del cierre y con permiso de administrador/gerente; debe quedar auditado.
- `open` / `paid` → `closed`: cierre operativo de la sesión.
- `open` → `cancelled`: sin pagos confirmados y con todas las líneas canceladas; requiere motivo.
- `paid` no puede pasar a `cancelled`; se usan devoluciones/reembolsos.

Reglas:

- El estado de cocina no se guarda como estado del pedido: se deriva de las líneas y comandas.
- La precuenta es un documento/evento, no un estado del pedido.
- Un pedido con saldo pendiente no se cierra.
- El total se calcula con líneas vigentes menos devoluciones/ajustes aprobados.

## 4. Línea de pedido (`order_items.status`)

| Estado | Significado |
|---|---|
| `draft` | Agregada al ticket, aún no enviada a cocina. |
| `sent` | Incluida en una comanda enviada a cocina. |
| `preparing` | Cocina comenzó la preparación. |
| `ready` | Lista para servir. |
| `served` | Entregada en la mesa. |
| `cancelled` | Cancelada antes del cobro; conserva historial. |
| `returned` | Devuelta después de servir/cobrar; conserva historial y reembolso si aplica. |

Transiciones:

- `draft` → `sent`: enviar solo líneas nuevas a cocina.
- `draft` → `cancelled`: quitar una línea no enviada, con motivo si la política lo exige.
- `sent` → `preparing` → `ready` → `served`.
- `sent` / `preparing` / `ready` / `served` → `cancelled`: requiere permiso, motivo y aviso a cocina si ya fue enviada.
- `served` → `returned`: devolución con motivo y reembolso cuando corresponda.
- Una línea `sent` no se edita: se cancela y se crea una nueva línea si el cliente cambia el pedido.
- No se permite retroceder de `preparing` a `sent` ni de `ready` a `preparing` sin una corrección auditada de cocina.

Campos mínimos: producto, descripción snapshot, cantidad, precio unitario snapshot, moneda, adicionales snapshot, observación, `added_at`, `sent_at`, `served_at`, `cancelled_at`, usuario y motivo.

## 5. Comanda de cocina (`kitchen_tickets.status`)

| Estado | Significado |
|---|---|
| `pending` | Comanda creada; ningún artículo comenzó. |
| `preparing` | Al menos un artículo está en preparación. |
| `ready` | Todos los artículos vigentes están listos. |
| `delivered` | Todos los artículos fueron entregados/servidos. Estado final operativo. |
| `cancelled` | Todos los artículos fueron cancelados. Estado final. |

Transiciones:

- `pending` → `preparing` → `ready` → `delivered`.
- `pending` / `preparing` / `ready` → `cancelled` si todos sus artículos fueron cancelados.
- Una cancelación parcial mantiene la comanda en el estado correspondiente a los artículos vigentes.
- La impresión tiene un estado independiente (`pending`, `printed`, `failed`) y nunca revierte la comanda.
- Reimprimir no cambia el estado de cocina; genera un evento `reprinted` y marca la copia como `COPY/REPRINT`.

## 6. Pago (`payments.status`)

| Estado | Significado |
|---|---|
| `pending` | Pago creado, pendiente de confirmación externa. |
| `confirmed` | Pago confirmado y conciliado. |
| `failed` | El proveedor o la operación falló; no cuenta para el saldo. |
| `cancelled` | Pago anulado antes de confirmarse. |
| `refunded` | Pago reembolsado total o parcialmente. |

Transiciones:

- `pending` → `confirmed` / `failed` / `cancelled`.
- `confirmed` → `refunded` (total o parcial).
- `failed` y `cancelled` son finales.
- En el MVP, los pagos manuales se guardan directamente como `confirmed` dentro de una transacción.
- Un pago confirmado no se edita; se anula con reembolso o ajuste auditado.
- La clave de idempotencia es única por operación para evitar duplicados por doble clic o reintento.

Campos mínimos: pedido, método, importe, moneda, tasa aplicada, importe en moneda base, referencia, cajero, caja/turno, `confirmed_at`, clave de idempotencia.

## 7. Reembolso (`refunds.status`)

| Estado | Significado |
|---|---|
| `requested` | Solicitud registrada. |
| `approved` | Autorizada por un usuario con permiso. |
| `completed` | Dinero/devuelto registrado y conciliado. |
| `rejected` | Rechazada; no afecta saldos. |
| `cancelled` | Anulada antes de completarse. |

Transiciones:

- `requested` → `approved` / `rejected` / `cancelled`.
- `approved` → `completed` / `cancelled`.
- `completed` es final.
- El importe acumulado de reembolsos no puede superar el pago o la línea original.
- Todo reembolso requiere motivo, usuario y referencia al pago/línea.

## 8. Turno de caja (`cash_sessions.status`)

| Estado | Significado |
|---|---|
| `open` | Turno abierto; admite movimientos y pagos. |
| `closed` | Turno cerrado y conciliado. Estado final. |

Transiciones:

- `open` → `closed`: requiere arqueo por moneda, total esperado, total contado y diferencia registrada.
- No se reabre un turno cerrado. Si hay un error, se crea un ajuste auditado o un nuevo turno.
- Los pagos, devoluciones y cierres requieren conexión en el MVP.

## 9. Usuario (`users.is_active`)

- `active`: puede iniciar sesión según su rol.
- `inactive`: no puede iniciar sesión; sus sesiones activas deben invalidarse.
- Un administrador no puede desactivarse a sí mismo ni dejar la instalación sin al menos un administrador activo.

## 10. Eventos auditables mínimos

- `auth.login`, `auth.logout`, `auth.failed`, `auth.password_reset_requested`, `auth.password_reset_completed`.
- `settings.updated`.
- `user.created`, `user.updated`, `user.activated`, `user.deactivated`, `user.password_reset`.
- `table.opened`, `table.moved`, `table.merged`, `table.closed`.
- `order.item_added`, `order.sent_to_kitchen`, `order.item_cancelled`, `order.item_returned`.
- `payment.confirmed`, `payment.refunded`, `cash_session.opened`, `cash_session.closed`.
- `kitchen.ticket_reprinted`, `kitchen.ticket_cancelled`.

Cada evento debe incluir actor, fecha, entidad afectada, datos anteriores/nuevos relevantes y motivo cuando aplique. Nunca registrar contraseñas, tokens, PAN completo ni CVV.
