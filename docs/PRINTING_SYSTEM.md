# Sistema de impresión

## Objetivo

Imprimir comandas de cocina y precuentas de caja sin perder pedidos cuando falla una impresora.

## Primera versión
- Vista HTML/CSS específica para papel térmico de 58/80 mm.
- Uso del diálogo de impresión del navegador.
- Configuración de encabezado, logo, nombre del restaurante y pie.
- Plantillas distintas para cocina y precuenta.
- Comanda incremental: imprime solo artículos nuevos desde el último envío.
- Reimpresión manual marcada como COPIA/REIMPRESIÓN.

## Cocina híbrida
- KDS web como fuente visual y respaldo.
- Impresión de comanda por estación cuando la configuración lo permite.
- Si falla impresión, el pedido sigue guardado y visible en KDS.
- Mostrar mensaje claro de fallo y permitir reintento manual.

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
