# Mesas, sesiones y POS táctil

Guía operativa de la Fase 03. La cocina y los cobros se implementan en fases posteriores.

## 1. Estructura

- **Salón (`dining_areas`):** agrupa mesas por zona. Tiene nombre, descripción, orden y estado.
- **Mesa (`dining_tables`):** pertenece a un salón; tiene nombre, capacidad, orden y disponibilidad.
- **Sesión (`table_sessions`):** se crea al abrir una mesa. Guarda ocupantes, estado, usuario que abre, hora y cierre.
- **Pedido (`orders`):** un pedido abierto por sesión, con moneda base snapshot.
- **Línea (`order_items`):** producto agregado con nombre, descripción, cantidad, precio, moneda, adicionales, observación, usuario y hora.

## 2. Estados

- Mesa: `free`, `occupied`, `bill_requested`, `inactive`. Se deriva de su sesión activa.
- Sesión: `open`, `bill_requested`, `closed`, `cancelled`.
- Pedido: `open`, `paid`, `closed`, `cancelled`. En Fase 03 solo se usa `open` y `closed`.
- Línea: `draft`, `sent`, `preparing`, `ready`, `served`, `cancelled`, `returned`. En Fase 03 solo se usa `draft`.

Ver `docs/STATE_MACHINES.md` para las transiciones completas.

## 3. Reglas de la mesa

- Solo puede existir una sesión activa por mesa; se valida con bloqueo de fila en transacción.
- La capacidad es una referencia: si los ocupantes la superan, el POS pide confirmación y la acción queda auditada.
- Trasladar una mesa mueve la sesión a una mesa libre; la mesa origen vuelve a estar libre.
- Unir mesas mueve las líneas del pedido origen al destino, suma ocupantes y cierra la sesión origen.
- Cerrar una mesa solo se permite si no quedan líneas vigentes. El saldo y los pagos llegan en Fase 05.
- Solicitar cuenta cambia la sesión a `bill_requested`; se puede cancelar la solicitud.

## 4. Reglas del pedido

- Al abrir una mesa se crea automáticamente un pedido en la moneda base de la instalación.
- Cada línea guarda snapshot del nombre, descripción, precio y moneda del producto; cambiar el catálogo no altera el ticket.
- Si el producto está en otra moneda, el precio se convierte con la tasa vigente y se guarda ya en moneda del pedido.
- Los adicionales se guardan como snapshot por línea, con nombre y ajuste de precio.
- Las líneas `draft` pueden quitarse con confirmación. Las líneas enviadas a cocina no se borrarán: se cancelarán con motivo en Fase 06.
- El envío a cocina aparece deshabilitado con etiqueta "Fase 04" para no prometer funcionalidad aún no implementada.

## 5. Experiencia táctil

- La pantalla de mesas muestra tarjetas grandes con estado, capacidad, ocupantes y total.
- El POS usa dos paneles: ticket a la izquierda y catálogo a la derecha en tablet horizontal.
- En tablet vertical y móvil se muestran pestañas Ticket/Productos; el total permanece visible.
- Los productos sin adicionales se agregan con un toque. Los que tienen grupos de adicionales abren una hoja inferior con opciones grandes, cantidad, observaciones rápidas y texto libre.
- Cada línea muestra hora `H:i`, cantidad, adicionales, observación y estado.

## 6. Permisos

- Administrador, Gerente, Cajero y Mozo pueden operar el POS.
- Cocina no accede al POS en esta fase; su pantalla llega en Fase 04.
- Solo Administrador configura salones y mesas.

## 7. Datos de ejemplo

`DemoDiningSeeder` crea dos salones y doce mesas para desarrollo. No se ejecuta en producción.
