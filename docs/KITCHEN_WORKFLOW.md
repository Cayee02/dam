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
