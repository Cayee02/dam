# Changelog

## 2.5.0 — 2026-11-26
- Fase 05 completada: turnos de caja, precuenta, pagos y división de cuentas.
- Arqueo de caja por PYG/USD/BRL con fondo inicial, contado y diferencia.
- Pagos mixtos y parciales con moneda recibida, tasa aplicada, importe base y vuelto.
- Idempotencia por pago para impedir duplicados por doble clic o reintento.
- Bloqueo del pedido durante el cobro para rechazar pagos que superen el saldo.
- Precuenta térmica no fiscal y comprobante interno de pago imprimibles.
- División por ocupante, producto o importe manual con reparto de sobrantes y saldo por comensal.
- Enlace de caja desde el ticket del POS para roles autorizados.
- Pruebas ampliadas a 113 casos, 340 aserciones, 0 fallos.

## 2.4.0 — 2026-11-26
- Fase 04 completada: estaciones de cocina, comandas incrementales, KDS e impresión.
- Envío a cocina desde el POS con una comanda por estación y numeración consecutiva.
- Protección contra duplicados: solo líneas `draft` se envían; reintentos sin artículos nuevos fallan con mensaje claro.
- KDS con columnas Pendiente/Preparando/Listo, filtro por estación y badge de comandas nuevas.
- Vista de impresión térmica 58/80 mm con marca COPIA/REIMPRESIÓN y confirmación manual o registro de fallo.
- Reimpresión y fallos de impresión auditados; el pedido permanece visible en KDS.
- Seed de estaciones Cocina, Bar y Postres; productos de ejemplo asignados a su estación.
- Pruebas ampliadas a 95 casos, 291 aserciones, 0 fallos.

## 2.3.0 — 2026-11-26
- Fase 03 completada: salones, mesas, sesiones con ocupantes y POS táctil de dos paneles.
- Apertura, traslado y unión de mesas con transacciones, una sola sesión activa y auditoría.
- Pedidos y líneas con snapshots de producto, precio, moneda y adicionales, registrados por hora.
- Ticket persistente con categorías, búsqueda, adicionales, observaciones rápidas y cantidades.
- Layout táctil dedicado con pestañas Ticket/Productos en tablet vertical y móvil.
- Botón "Enviar a cocina" visible pero deshabilitado y marcado como Fase 04.
- Seed opcional `DemoDiningSeeder` con 2 salones y 12 mesas de ejemplo.
- Pruebas ampliadas a 79 casos, 239 aserciones, 0 fallos.

## 2.2.0 — 2026-11-26
- Fase 02 completada: catálogo con categorías, productos con foto, adicionales y stock/costo opcionales.
- Traducciones ES/EN/KO de categorías, productos, grupos y opciones con fallback al idioma base.
- Tasas de cambio por par de monedas, conversión inversa automática y probador de conversión sin guardar.
- Métodos de pago seedados y gestionables (efectivo, tarjeta, PIX, transferencia y otros).
- Vista previa del catálogo con tarjetas táctiles, nombre y precio.
- Servicios `CurrencyService` y `ProductPricingService` con decimales y validación de grupos de adicionales.
- Seed opcional `DemoCatalogSeeder` con platos coreanos de ejemplo.
- Pruebas ampliadas a 59 casos, 178 aserciones, 0 fallos.

## 2.1.0 — 2026-11-26
- Implementada la base real del sistema con Laravel 13, Livewire 4, Volt y Bootstrap 5.
- Fase 00 cerrada con decisiones, estados y preguntas abiertas documentadas; sin prototipo separado.
- Fase 01 completada: configuración white label, logo y colores, autenticación, recuperación de contraseña, roles, sidebar y auditoría.
- Idiomas ES/EN/KO en la interfaz y formato decimal de PYG/USD/BRL sin uso de float.
- Roles fijos con enum y Gates; usuario inactivo sin acceso; comando seguro `app:create-admin`.
- Base MySQL nueva `leo_restaurant_v2`, sin tablas ni campos multi-tenant.
- Panel responsive para desktop y tablet con 33 pruebas automatizadas en verde.

## 2.0.0 — 2026-11-25
- Cambio de producto: instalación individual en dominio propio; ya no es SaaS.
- Eliminado el enfoque multi-tenant y el panel central de restaurantes.
- Simplificada arquitectura a monolito modular Laravel.
- UX táctil como prioridad: ticket a la izquierda y catálogo a la derecha.
- Impresión del navegador/KDS primero; Print Bridge queda como opción futura.
- Offline limitado a recursos y borradores; pagos/caja/fiscal requieren conexión.
- Roadmap reorganizado para priorizar instalación, mesas, pedidos, cocina y caja.

## 1.0.0 — 2026-11-24
- Documentación inicial del producto.
