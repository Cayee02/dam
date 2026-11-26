# Relaciones principales

- Usuario crea muchos pedidos y eventos.
- Área contiene muchas mesas.
- Mesa tiene muchas sesiones históricas; solo una sesión activa a la vez.
- Sesión de mesa contiene uno o varios pedidos según decisión de negocio.
- Pedido contiene líneas de pedido y eventos.
- Línea puede tener adicionales y asignación opcional a comensal.
- Pedido puede generar varios tickets de cocina incrementales.
- Ticket pertenece a estación y contiene líneas específicas.
- Pedido tiene una precuenta y uno o varios pagos.
- Pago utiliza un método configurable.
- Reembolso/devolución referencia pago y/o línea según el caso.
- Producto pertenece a categoría y tiene traducciones e imágenes.
- Producto puede tener grupos de adicionales.
- Producto puede tener inventario opcional.

No existen entidades Tenant ni relaciones multi-tenant.
