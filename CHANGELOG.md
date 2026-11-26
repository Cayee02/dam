# Changelog

## 2.8.0 — 2026-11-26
- Fase 08 completada: reportes diarios, de ventas y de caja con totales DECIMAL conciliados.
- Reporte de ventas por producto, método de pago y usuario, con filtros de fecha y exportación CSV.
- Resumen de caja por turno con fondo inicial, contado y diferencia por moneda.
- Roles: Administrador/Gerente ven todos los reportes; Cajero solo el resumen de caja.
- Adaptador fiscal aislado y deshabilitado por defecto, sin endpoints, XML, CDC ni firma inventados.
- Documentación del adaptador y ADR-0007; precuenta sigue siendo no fiscal.
- Pruebas ampliadas a 149 casos, 438 aserciones, 0 fallos.

## 2.7.2 — 2026-11-26
- Corregido el error de Livewire en `/cash/orders/{order}`: el componente tenía dos elementos raíz.
- Botones con estilo premium: gradientes, sombras suaves, hover/active táctil y variantes alineadas a la marca.
- Eliminado el subrayado del sidebar y del enlace de marca.
- Añadida prueba de regresión que renderiza el checkout por HTTP.

## 2.7.1 — 2026-11-26
- Corregido el cierre de mesa: ahora permite cerrar cuando la cuenta está saldada, aunque tenga artículos.
- Confirmaciones propias del sistema: se sustituyó el `confirm()` del navegador por un modal táctil de la app.
- Corregida la aplicación de colores del panel: las variables dinámicas se cargan ahora después de los assets de Vite.
- Eliminado `public/hot` obsoleto, que hacía que el panel cargara estilos y JS de un servidor Vite inexistente.
- Corregidas las URLs de imágenes: logo y fotos usan rutas relativas `/storage/...` aunque `APP_URL` apunte a otro host.
- Manifest e iconos PWA usan rutas relativas para funcionar desde cualquier dominio de acceso.

## 2.7.0 — 2026-11-26
- Notificaciones tipo noty: toasts laterales, no invasivos, con posición y duración configurables desde Configuración.
- Dashboard universal para todos los roles: sin datos de dinero, con accesos rápidos grandes y información operativa común.
- Fase 07 completada: manifest PWA con branding, iconos 192/512, service worker y página offline.
- Indicador online/offline en panel y POS.
- Borradores locales en IndexedDB marcados como NO enviados a cocina; sin sincronización automática para evitar duplicados.
- Pruebas ampliadas a 137 casos, 399 aserciones, 0 fallos.

## 2.6.1 — 2026-11-26
- Corregido el estado de las fases en el dashboard: 00–06 completadas y 07 activa.
- Eliminado del sidebar el item “Pedidos” deshabilitado con etiqueta “Fase 4”; los pedidos se gestionan desde POS y Caja.
- Limpiadas las claves de traducción de fases obsoletas.
- Añadida prueba de regresión para el estado del dashboard.

## 2.6.0 — 2026-11-26
- Fase 06 completada: cancelaciones, devoluciones, reembolsos e inventario opcional.
- Cancelación de artículos con motivo y usuario; las líneas enviadas nunca se borran.
- Devolución de platos servidos con reembolso vinculado al pago original y límite de importe.
- Pagos pasan a `partially_refunded` o `refunded`; el saldo del pedido descuenta reembolsos.
- Historial por pedido con eventos de cancelación, devolución, reembolso y stock.
- Inventario global opcional con control por producto, movimientos y reposición en devoluciones.
- Reimpresión y cancelación visibles en KDS.
- Pruebas ampliadas a 131 casos, 375 aserciones, 0 fallos.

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
