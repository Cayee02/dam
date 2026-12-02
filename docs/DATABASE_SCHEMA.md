# Esquema de base de datos — guía inicial

Diseñar para una sola instalación/restaurante. No agregar `tenant_id` a tablas.

## Implementado en Fase 01

- `users`: nombre, correo único, contraseña hasheada, rol (`admin`, `manager`, `cashier`, `waiter`, `kitchen`), estado activo, último acceso y `remember_token`.
- `restaurant_profiles`: fila única de configuración white label (nombre comercial, razón social, RUC, contacto, logo, colores, moneda base, idioma predeterminado y zona horaria).
- `audit_logs`: evento, actor, entidad afectada, valores anteriores/nuevos, IP, user agent y fecha. Solo lectura desde la aplicación.
- `translations`: tabla polimórfica única con `translatable_type`, `translatable_id`, `locale`, `key` y `value`; evita cinco tablas paralelas y mantiene fallback por idioma.
- `categories`, `products`, `modifier_groups`, `modifiers` y `modifier_group_product`: catálogo con imágenes, precios DECIMAL y adicionales.
- `exchange_rates`: pares de monedas con tasa DECIMAL(18,8), vigencia y usuario que la registró.
- `payment_methods`: métodos configurables con tipo, referencia opcional, icono, orden y estado.
- `dining_areas`, `dining_tables`: salones y mesas con capacidad y disponibilidad.
- `table_sessions`: sesión activa por mesa con número de ocupantes, estado, apertura y cierre.
- `orders`, `order_items`, `order_item_modifiers`: pedido de la sesión y líneas con snapshots de producto, precio, moneda, adicionales, observación y hora.
- `kitchen_stations`, `kitchen_tickets`, `kitchen_ticket_items`: estaciones, comandas incrementales y líneas enviadas con snapshot de adicionales.
- `products.kitchen_station_id`: estación de preparación de cada producto (nullable; usa la estación por defecto si falta).
- `cash_sessions`, `cash_session_currencies`: turnos con fondo inicial, contado y diferencia por moneda.
- `payments`: pagos con método, moneda recibida, tasa, importe base, referencia, vuelto, comensal y clave de idempotencia.
- `prechecks`: precuentas con numeración, reimpresiones y auditoría.
- `order_splits`, `orders.split_mode`, `order_items.assigned_to`: división de cuenta y asignación de artículos a comensales.
- `order_events`: historial por pedido de altas, cancelaciones, devoluciones, reembolsos y stock.
- `refunds`: devoluciones con pago original, artículo, importe, motivo, estado y aprobación.
- `stock_movements`: entradas/salidas con cantidad, stock resultante, motivo y referencia polimórfica.
- `order_items` campos de cancelación/devolución; `restaurant_profiles.inventory_enabled`.
- `password_reset_tokens`, `sessions`, `cache`, `jobs` y `failed_jobs`: infraestructura estándar de Laravel.

No existen tablas `tenants`, `tenant_*`, `memberships` ni `platform_users`.

## Fase 10 — Smart Dining

- `table_qr_codes`: identificador seguro por mesa (`token` aleatorio de 48 caracteres), estado `active`/`revoked`, contador de escaneos, último escaneo y auditoría de creación/revocación. Permite regenerar sin perder historial. Ver `docs/SMART_DINING.md`.
- `customer_sessions`: visitante anónimo independiente del personal (`visitor_token`, idioma, inicio y última actividad). Sostiene el carrito y evita contar escaneos repetidos.
- `orders`: columnas `source` (`pos`/`digital`), `digital_status` (`pending_confirmation`/`confirmed`/`cancelled`) y `digital_reference` para idempotencia del envío.
- `restaurant_profiles.smart_dining_settings`: JSON con habilitaciones del portal, modalidad de pedidos, mensaje de bienvenida y branding.
- Los actores de `order_items`, `order_events`, `stock_movements` y `kitchen_tickets` pueden ser nulos cuando la acción la genera el sistema (pedido digital).
- `service_requests`: solicitudes de mozo, cuenta o asistencia con estado `pending`/`attended`/`finished`, mensaje, visitante de origen, empleado que atiende y marcas de tiempo. Controla duplicados por mesa/tipo y por visitante.
- `products.menu_code` (único, nullable) es el N.º de carta; `order_items.menu_code` y `kitchen_ticket_items.menu_code` guardan su snapshot.
- `digital_events`: eventos reales del portal (`qr_scan`, `digital_order`, `digital_order_confirmed`, `service_request`) con mesa, QR, visitante anónimo, pedido o solicitud asociados y `occurred_at`. Alimenta `/reports/digital`; no guarda importes cobrados ni datos personales.

## Tablas principales sugeridas para fases posteriores

- `users`, `roles`, `permissions`, `role_user` (o solución equivalente simple).
- `settings`, `restaurant_profiles`.
- `languages`, `currencies`, `exchange_rates`.
- `categories`, `products`, `product_translations`, `product_images`.
- `modifier_groups`, `modifiers`, `product_modifier_group`.
- `dining_areas`, `dining_tables`, `table_sessions`.
- `orders`, `order_items`, `order_item_modifiers`, `order_events`.
- `kitchen_stations`, `kitchen_tickets`, `kitchen_ticket_items`.
- `payment_methods`, `cash_registers`, `cash_sessions`, `payments`, `refunds`.
- `stock_movements` (opcional).
- `audit_logs`.
- Tablas fiscales aisladas para SIFEN cuando se implemente.

## Reglas
- PK bigint o ULID/UUID según convenga; no complicar sin motivo.
- Importes DECIMAL(18,4) o precisión definida por moneda/regla.
- Cantidades DECIMAL para productos fraccionables.
- Guardar snapshots en líneas de pedido.
- Índices en estados, fechas, mesa, pedido y método de pago.
- Foreign keys e integridad referencial.
- No crear tablas `tenants` ni campos `tenant_id`.
- Confirmar relaciones y migraciones con pruebas antes de expandir el esquema.
