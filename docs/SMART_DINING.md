# Leo Smart Dining Experience

Módulo de experiencia digital para clientes. Se implementa por fases (10 a 16) dentro de la misma instalación de Leo Restaurant. No es un sistema aparte ni multi-tenant.

## Principios

- El cliente no crea cuenta ni descarga una app para empezar: escanea un QR y usa el navegador.
- Se reutilizan mesas, catálogo, traducciones, pedidos, cocina, impresión y configuración existentes.
- El portal no cobra, no descuenta stock por su cuenta y no modifica importes: el servidor calcula todo desde el catálogo.
- La identidad visual del restaurante manda; la firma de Leo Systems es discreta y configurable.
- Ningún QR de mesa es fiscal ni de pago (SIFEN y PIX son procesos distintos).

## Arquitectura prevista

| Capa | Componente | Estado |
|---|---|---|
| Mesa | `dining_tables` + `DiningTable::status()` | existente |
| QR | `table_qr_codes` (token aleatorio, estado, escaneos) | Fase 10 |
| Portal público | rutas `/mesa/{token}` y `/mesa/{token}/menu`, layout `portal` | Fase 11 |
| Visitante anónimo | `customer_sessions` (token propio, idioma, actividad) | Fase 11 |
| Catálogo | `products`, `categories`, `modifiers`, `translations` | existente |
| Pedido digital | `orders.source`, `digital_status`, `digital_reference` + `order_items` | Fase 12 |
| Carrito | sesión del visitante (`portal_cart.{token}`) | Fase 12 |
| Atención | `service_requests` con tipos mozo/cuenta/asistencia | Fase 13 |
| Configuración | `restaurant_profiles.smart_dining_settings` (JSON) | Fase 14 |
| Analítica | eventos reales de QR, visitas y solicitudes | Fase 15 |

## Fase 10 — QR de mesa (implementada)

Rutas administrativas (gated por `manage-dining`):

- `GET /dining/qr-codes` — gestión.
- `POST` vía Livewire — generar individual, generar todos, revocar.
- `GET /dining/qr-codes/{qr}/png` — descarga PNG con logo.
- `GET /dining/qr-codes/pdf` — PDF imprimible con todos los códigos activos.

Seguridad: el token tiene 48 caracteres aleatorios; no se usa el ID de la mesa. Regenerar revoca el código anterior. Revocar deja el código inactivo y conserva el historial.

## Fase 11 — Portal público (implementada)

- `GET /mesa/{token}` — bienvenida: logo, nombre comercial, mesa e idioma.
- `GET /mesa/{token}/menu` — menú digital en tarjetas con categorías, búsqueda, foto, descripción, precio y adicionales.
- La bienvenida tiene un tratamiento premium: hero editorial con la identidad del restaurante, CTA grandes y tarjetas de atención con icono y descripción; en tablet se organiza en columnas.
- Token inválido, revocado o de mesa inactiva: **404**.
- `customer_sessions` guarda la identidad anónima del visitante y evita contar dos escaneos de la misma visita.
- El portal muestra la firma **Powered by Leo Systems** con enlace a `https://leo-systems-py.com`, sin reemplazar la identidad visual del restaurante.

## Fase 12 — Carrito y pedidos digitales (implementada)

- El carrito se conserva en la sesión del visitante; cantidades, adicionales y observaciones se recalculan en servidor desde el catálogo.
- Modalidad configurable `confirmation` (por defecto) o `direct` en `restaurant_profiles.smart_dining_settings`.
- Confirmación: el pedido aparece en el POS con **Confirmar pedido digital**; al confirmar se envía a cocina.
- Directo: se envía a cocina al recibir el pedido.
- Un pedido digital **nunca** crea un pago ni modifica el saldo de caja; la precuenta y el cobro siguen en el POS.

## Fase 13 — Atención (implementada)

- Desde el portal: **Solicitar mozo**, **Solicitar cuenta** y **Consulta o asistencia**, con confirmación inmediata.
- Límite de una solicitud pendiente por tipo y mesa, y espera de 1 minuto por visitante.
- Panel `/attention` para el personal con mesa, tipo, hora, tiempo transcurrido, empleado y acciones **Atender** / **Finalizar**.
- Badge de pendientes en la barra superior, acceso desde el dashboard e indicador en las mesas del POS.
- Notificaciones mediante toast y polling; sin dependencias de tiempo real nuevas.
- Campana de atención sin recargar la página en el POS (`/pos/tables` y `/pos/session`) y en el panel admin: badge con pendientes que enlaza a `/attention`, se actualiza cada 2 s, reproduce un sonido de notificación cuando llega una solicitud nueva; `/attention` también se refresca cada 2 s.

## Menú en PDF

- El PDF original del restaurante se sirve como archivo estático en `/menus/menu.pdf` (`public/menus/menu.pdf`) y viaja con el proyecto en cada despliegue.
- Botones **Ver menú PDF** en la bienvenida y en el menú digital; se abre en el visor nativo del navegador (paginación y zoom).
- Se reemplaza desde **Configuración → Menú en PDF** (`/settings`, `manage-settings`), con validación PDF y auditoría.
- Detalles y pasos de migración: `docs/MENU_PDF.md`.

## Vista de consumo del cliente

- `GET /mesa/{token}/cuenta` (botón **Ver mi consumo** en la bienvenida) muestra los artículos del pedido activo y el total.
- El total se muestra en la moneda base del restaurante y en equivalentes PYG, USD y BRL con las tasas guardadas.
- Es un resumen comercial: no es factura, precuenta fiscal ni comprobante de pago.

## Fase 14 — PWA, branding y personalización (implementada)

- Manifiesto por mesa en `/mesa/{token}/manifest.webmanifest`, con `start_url`/`scope` del portal e iconos del restaurante.
- El layout del portal apunta a ese manifiesto; el botón **Instalar menú** aparece sólo cuando el navegador lo permite y nunca instala automáticamente.
- Service worker `sw-portal.js` guarda recursos estáticos y una página de respaldo; no cachea pedidos, pagos ni datos del cliente.
- `/settings/smart-dining` (`manage-settings`) controla: portal activo, pedidos digitales, solicitudes de mozo y cuenta, modalidad de pedidos, mensaje de bienvenida, imagen de portada y firma **Powered by Leo Systems**.
- Si `portal_enabled` es falso, las rutas del portal devuelven 404.
- La identidad visual del restaurante no se reemplaza; la firma de Leo Systems es discreta y se puede desactivar.

## Fase 15 — Analítica digital (implementada)

- `digital_events` registra sólo acciones reales: primera visita por QR, pedido digital enviado, confirmación por personal y solicitudes de atención.
- Reporte `/reports/digital` con rango de fechas, KPI y tablas por día, mesa, tipo de solicitud y estado de pedido.
- Los reintentos y duplicados no generan eventos extra; los eventos de pedido/confirmación se escriben dentro de su transacción.
- No se cuentan visitas a páginas ni importes cobrados: esos datos pertenecen a otros reportes.

## Fases siguientes

Ver `ai/PHASES/PHASE_15.md` y el `ROADMAP.md` para el detalle de la Fase 16. No se marca una fase como terminada sin implementación, pruebas y documentación.
