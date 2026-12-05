# Sistema de impresión

## Objetivo

Imprimir comandas de cocina y precuentas de caja sin perder pedidos cuando falla una impresora.

## Primera versión
- Vista HTML/CSS específica para papel térmico de 58/80 mm.
- Uso del diálogo de impresión del navegador.
- Configuración de encabezado, logo, nombre del restaurante y pie.
- Plantillas distintas para cocina y precuenta.
- La precuenta se puede generar desde el POS (`/pos/session/`) con el botón **Imprimir precuenta**, accesible para mozos y roles con permiso de cobro; la reimpresión se marca como copia.
- En `/cash/orders` las cuentas saldadas muestran **Comprobante de pago** (uno por pago registrado) y **Ticket de compra** (`/cash/orders/{order}/ticket`) con artículos y pagos. El acceso está restringido a `charge` y rechaza cuentas con saldo pendiente.
- Comanda incremental: imprime solo artículos nuevos desde el último envío.
- Reimpresión manual marcada como COPIA/REIMPRESIÓN.

## Cocina híbrida
- KDS web como fuente visual y respaldo.
- Impresión de comanda por estación cuando la configuración lo permite.
- Si falla impresión, el pedido sigue guardado y visible en KDS.
- Mostrar mensaje claro de fallo y permitir reintento manual.

## Impresión de ventas configurable

Desde **Configuración → Impresión de ventas** (`/settings/sales-print`) se ajusta el comprobante de cobro sin tocar código:

- Papel **80 mm** (recomendado) o **58 mm**, y **1 a 3 copias**.
- Tamaño de letra (chico/mediano/grande) e intensidad (normal/alta/máxima) para compensar tickets térmicos con trazo gris.
- Bloques activables: logo, dirección, teléfono, código de barras, SKU, desglose de impuestos, equivalencias USD/BRL, cotizaciones del día, cajero y vendedor.
- Mensaje de pie y política de cambios con contador de caracteres.
- Impresión automática al confirmar la venta y **vista previa en vivo** antes de guardar.

La configuración se guarda en `restaurant_profiles.sales_print_settings` y la aplica el componente compartido `components/print/document.blade.php`. La impresora declarada para caja y cocina es **Laimonton RP331A (80 mm, 250 mm/s)**.

### Idioma y parámetros compartidos

- Todas las vistas térmicas (comprobante de cobro, precuenta y comanda de cocina) usan el mismo componente: papel, copias, tamaño, intensidad, auto-print y encabezado se toman de `/settings/sales-print`.
- La estación de cocina sólo puede fijar su ancho de papel; el resto de parámetros sigue viniendo de la configuración global.
- `PrintTextService` imprime etiquetas y nombres de platos/adicionales en **español y coreano** (`ES / KO`). Si no hay traducción coreana, usa el nombre del pedido; si el producto se borró, usa el snapshot original.
- El interruptor **Imprimir en español y coreano** permite desactivar el modo bilingüe. Los textos escritos por el usuario (mensaje de pie y política de cambios) no se traducen.
- El SKU mostrado es el código interno real `P-{id}` del producto; no se inventa un valor.
- El desglose de impuestos usa la convención de IVA incluido 10% ya presente en el sistema. Las cotizaciones del día salen de `exchange_rates`.
- En impresoras de red/bridge, ESC/POS usa CP437 por defecto: el coreano se imprime desde el navegador. El interruptor **UTF-8 en impresora térmica** envía los bytes UTF-8 tal cual y sólo debe activarse si el modelo soporta UTF-8; sin evidencia del fabricante no se promete que imprima caracteres coreanos.

## Impresoras de red y cola de impresión

Desde **Configuración → Impresoras y colas** (`/settings/printers`) se registran las impresoras térmicas de **caja** y **cocina**:

- **Nombre, uso** (caja/cocina) y **estación** de cocina opcional.
- **Conexión**: `Red (IP)` envía ESC/POS por TCP al puerto 9100; `Bridge local` hace POST con token a un agente; `Navegador` deja el trabajo pendiente para imprimir desde el diálogo del navegador.
- **Papel** 80/58 mm, copias y activación.
- Botón **Probar** y **Reintentar** para trabajos fallidos.

Modelo recomendado declarado: **Laimonton RP331A, 80 mm, 250 mm/s**, una para caja y otra para cocina, con IP fija en la red del restaurante.

### Flujo

1. Al enviar una comanda, `KitchenService` crea la comanda dentro de una transacción y, **ya fuera de ella**, encola un trabajo de impresión por estación. La comanda queda guardada y visible en KDS **aunque la impresora falle**.
2. Al confirmar un pago, `PaymentService` registra el pago dentro de su transacción y, **después de confirmarla**, encola el comprobante en la impresora de caja. El pago queda registrado aunque falle la impresión.
3. Al cancelar una línea que ya había sido enviada, `CancellationService` encola un aviso de cancelación en la impresora de cocina de la estación correspondiente (ya fuera de su transacción).
4. Cada trabajo de red/bridge se despacha como un `App\Jobs\SendPrintJob` (`ShouldQueue`), nunca de forma síncrona dentro de la transacción que lo generó. Si falla, el propio job se reprograma con backoff creciente (1 s, 5 s y 10 s) hasta agotar 4 intentos; recién ahí queda **Fallido** de forma definitiva.
5. `php artisan app:process-print-queue` sigue siendo el respaldo sin necesidad de un worker: revisa los trabajos **Pendientes** y los envía directamente. Un `claim` atómico evita que un worker y el cron impriman el mismo trabajo dos veces si corren a la vez.
6. Con `QUEUE_CONNECTION=database` (por defecto) y sin `php artisan queue:work` corriendo, los trabajos igual se imprimen gracias al cron del paso 5; si además se ejecuta un worker, la impresión y los reintentos son casi instantáneos. No se requiere Redis en ningún caso.

La vista de cocina muestra el estado de impresión de cada comanda, incluido el fallo, para que el personal sepa si debe reimprimir manualmente.

### Límites de la impresión automática
El navegador no permite impresión silenciosa universal: la opción abre el diálogo de impresión del navegador. Para envío directo sin diálogo haría falta un agente local (`Leo Print Bridge`) o impresión de red, que queda como mejora opcional y documentada, no como requisito del MVP.

### SIFEN
El bloque **QR fiscal (SIFEN)** aparece bloqueado y desactivado. No se habilita sin homologación DNIT y validación profesional; el comprobante sigue siendo **comercial no fiscal**.

## Límites
La impresión silenciosa no es universal en navegadores. No afirmar que el ticket salió físicamente sin confirmación del dispositivo/protocolo. No hacer obligatorio un Print Bridge en MVP.

## Futuro opcional
Evaluar agente local Leo Print Bridge o impresión de red tras probar modelos de impresoras, sistema operativo y entorno real del restaurante. Documentar autenticación y cola segura antes de implementarlo.

## Implementado en Fase 04

- Vista térmica HTML/CSS para papel de 58/80 mm por estación.
- Botón que abre el diálogo de impresión del navegador; no se promete impresión silenciosa.
- Reimpresión auditada con cabecera COPIA/REIMPRESIÓN y contador.
- Confirmación manual de impresión o registro de fallo (`print_status`), sin alterar el estado de cocina ni el pedido.
- KDS permanece como fuente visual y respaldo si la impresora falla.
- Pendiente: probar modelos reales, drivers y ancho de papel en el restaurante.
