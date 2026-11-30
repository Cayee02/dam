# Guía UI/UX — simple y táctil

## Objetivo

Que un mozo nuevo pueda abrir una mesa y cargar un pedido con mínima capacitación.

## POS táctil

En tablet horizontal y desktop:
- Izquierda: ticket/pedido actual.
- Derecha: catálogo de productos.
- Encabezado fijo: mesa, ocupantes, mozo y estado.
- Pie del ticket: subtotal/total y acción principal Enviar a cocina.

En tablet vertical:
- Mostrar selector visible Ticket / Productos o paneles apilados.
- No comprimir botones ni texto para forzar dos columnas.

## Catálogo
- Categorías como chips/botones grandes.
- Productos en tarjetas con imagen, nombre y precio.
- Búsqueda simple y visible.
- No abrir detalle si el producto no tiene opciones.
- Si tiene adicionales, mostrar selector directo y compacto.
- Observaciones con opciones rápidas y campo libre.

## Ticket
- Mostrar cada artículo con hora, cantidad, nombre, adicionales y observación.
- Separar visualmente artículos nuevos, enviados y listos.
- Permitir editar borradores antes de enviar.
- Cancelar líneas enviadas requiere permiso y motivo.
- Mostrar total siempre visible.

## Caja
- Mostrar total, pagado y saldo.
- Botones grandes para cada método de pago.
- Permitir agregar varios medios en una misma operación.
- División por ocupante con resumen fácil de entender.

## Cocina
- Tarjetas grandes con mesa, hora, artículos y notas.
- Estados legibles por color y texto; no depender solo del color.
- Ordenar por antigüedad.
- Acción rápida para marcar Preparando/Listo.

## Reglas generales
- Objetivos táctiles mínimo 44–48 px.
- Tipografía legible y contraste AA como objetivo.
- Evitar menús profundos, modales apilados, tablas densas y campos innecesarios.
- Confirmar acciones destructivas.
- Feedback visible para guardado, envío, error de red e impresión.
- Probar con tablet real en orientación horizontal y vertical.

## Vista previa del catálogo (Fase 02)

- Las tarjetas de producto usan foto, categoría, nombre, descripción corta y precio visible.
- Los chips de categoría tienen al menos 48 px de alto y filtran con un toque.
- La grilla se adapta a tablet horizontal, vertical y móvil sin comprimir botones.
- Esta vista es comercial: no permite crear pedidos; esa acción se realiza en el POS de la Fase 03.

## POS táctil (Fase 03)

- Tablet horizontal/desktop: ticket a la izquierda y catálogo a la derecha, con total siempre visible.
- Tablet vertical/móvil: pestañas grandes Ticket/Productos; el total y la mesa se mantienen visibles.
- Las tarjetas de producto tienen foto, nombre y precio, con botones de al menos 48 px.
- Los productos sin adicionales se agregan con un toque; los que tienen opciones abren una hoja compacta.
- El ticket muestra hora, cantidad, adicionales, observación y estado de cada línea.
- "Enviar a cocina" envía solo artículos nuevos y deshabilita el botón mientras procesa para evitar duplicados.
- Las líneas enviadas cambian de estado y dejan de ser eliminables desde el ticket.

## KDS / Cocina (Fase 04)

- Tres columnas amplias: Pendiente, Preparando y Listo; se actualizan con polling corto.
- Tarjetas grandes con comanda, mesa, ocupantes, hora, artículos, adicionales y observación.
- Badge NUEVA para comandas recientes y contador de pendientes en el encabezado.
- Filtro por estación con chips táctiles.
- Impresión mediante vista térmica; la interfaz indica si está pendiente, impresa o fallida, y permite reimprimir marcando la copia.

## Caja y pagos (Fase 05)

- El checkout muestra siempre total, pagado y saldo en tarjetas grandes antes de cualquier acción.
- Los métodos de pago son botones grandes con icono, nombre y tipo; el formulario aparece solo al elegir uno.
- El efectivo calcula vuelto automáticamente y lo muestra antes de confirmar.
- La división usa selección de modo y tablas simples con total, pagado y saldo por comensal.
- La precuenta y el comprobante interno se imprimen desde vistas térmicas, sin prometer impresión silenciosa.

## Cancelaciones y devoluciones (Fase 06)

- El ticket del POS muestra un botón de cancelación corto que pide motivo antes de confirmar.
- Las líneas canceladas desaparecen del ticket activo pero quedan en el historial del pedido.
- KDS marca los artículos cancelados para que cocina no los prepare.
- En caja, los platos servidos pueden devolverse con motivo y reembolso; el importe se muestra antes de confirmar.
- El panel de inventario usa una tabla clara de movimientos con entradas/salidas y stock resultante.

## Notificaciones y dashboard (Fase 07)

- Los mensajes de confirmación son toasts laterales, breves y no bloquean la pantalla táctil.
- El administrador configura esquina y duración; si se desactivan, la operación continúa igual.
- Las validaciones de formulario siguen mostrándose junto al campo; los toasts solo confirman acciones.
- El dashboard es el mismo para todos los roles y no muestra importes, ingresos ni comisiones.
- Los accesos rápidos son tarjetas grandes con icono, título y descripción, con objetivo táctil amplio.
- En tablet vertical y móvil la grilla de accesos se adapta sin reducir los botones por debajo de 48 px.

## Estilo de botones y navegación

- Los botones usan la paleta de la instalación: degradados suaves, sombra ligera y realce al tacto.
- Todas las variantes (primaria, secundaria, éxito, advertencia, peligro) respetan los tokens de marca.
- El sidebar y la marca no muestran subrayado, incluso en hover o foco; el foco se indica con contorno.
- Los botones usan un acabado translúcido ("glass") con desenfoque ligero, brillo interior y sombra del color de marca; el texto mantiene contraste.
- El sidebar tiene un rail lateral de marca, textura sutil de cocina, etiquetas tipo comanda y resplandor en el módulo activo.
- El preloader aparece una vez por sesión: muestra la marca, una olla con vapor animado y una barra de progreso; se puede tocar para omitirlo.
- Durante peticiones Livewire aparece una barra superior delgada con el color de marca, sin bloquear la interacción.
- El preloader también se gestiona en navegaciones `wire:navigate`, por lo que nunca queda fijo tras cambiar de pantalla.
- Bootstrap se carga antes que los tokens del sistema para que las variantes de botones hereden siempre la paleta configurada.
- La selección de mesas muestra un resumen libre/ocupada/cuenta solicitada y tarjetas con número grande, acción principal de 56 px y herramientas táctiles de 48 px.

## Estados de error

- Los errores 403, 404, 419, 429, 500 y 503 usan una tarjeta con el logo, el nombre y los colores del restaurante; nunca el mensaje genérico del framework.
- El texto explica qué pasó y qué hacer: permiso insuficiente, página/código no encontrado, sesión vencida, demasiados intentos o problema temporal.
- En el portal, un QR inválido o revocado avisa que el código no está disponible y pide ayuda al personal, sin revelar el motivo de la revocación.
- Las acciones de recuperación son botones de al menos 48 px: "Volver al inicio" para el personal, "Iniciar sesión" para invitados y cierre de sesión cuando ayuda cambiar de usuario.
- Nunca se muestran mensajes de excepción, rutas internas ni stack traces; los problemas técnicos quedan en los logs.
- La tarjeta se adapta a móvil y tablet, respeta `prefers-reduced-motion` y mantiene el foco visible con contorno de marca.
