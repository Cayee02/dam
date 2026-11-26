# Flujo de cocina

1. Mozo abre una mesa y registra ocupantes.
2. Agrega productos al ticket; cada línea conserva hora de agregado.
3. Al tocar Enviar a cocina, el servidor confirma el lote.
4. Se crea una comanda incremental por estación con solo líneas nuevas.
5. La comanda aparece en KDS y se imprime si la estación tiene impresión configurada.
6. Cocina marca Preparando y luego Listo.
7. Mozo ve el estado actualizado.
8. Si se agregan más productos, se crea otro lote sin duplicar los anteriores.
9. Cancelar una línea enviada requiere permiso y motivo; cocina recibe aviso de cancelación.

Estados mínimos: Pendiente, Preparando, Listo, Entregado y Cancelado. La impresión es complementaria; KDS conserva el pedido si la impresora falla.

## Implementado en Fase 04

- El envío crea una comanda por estación con numeración `CODE-001`, `CODE-002`, etc.
- Solo se envían líneas `draft`; después del envío pasan a `sent` y ya no se pueden quitar desde el POS.
- KDS actualiza comanda y líneas juntas al pasar a Preparando, Listo y Entregado.
- Un reintento sin artículos nuevos muestra “No hay artículos nuevos” y no crea comandas duplicadas.
- Las cancelaciones posteriores al envío llegan en Fase 06 con motivo y aviso a cocina.
