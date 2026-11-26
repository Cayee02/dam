# Catálogo, precios y métodos de pago

Esta guía describe las reglas implementadas en la Fase 02. El POS táctil y los cobros pertenecen a fases posteriores.

## 1. Estructura

- **Categorías:** nombre base, descripción, orden y visibilidad. Pueden desactivarse sin borrarse.
- **Productos:** pertenecen a una categoría; tienen foto opcional, nombre, descripción, precio, moneda, disponibilidad y orden.
- **Adicionales:** se agrupan en `modifier_groups` con mínimo y máximo de selecciones. Cada opción puede tener ajuste de precio.
- **Traducciones:** tabla polimórfica `translations` con `locale` y `key`. El nombre base actúa como español por defecto; se guardan traducciones EN/KO.

## 2. Idiomas

El orden de resolución de un texto es:

1. Traducción del idioma activo de sesión.
2. Traducción del idioma base configurado en el perfil del restaurante.
3. Campo base de la tabla (`name`, `description`).

La vista previa del catálogo usa el idioma activo. Los nombres comerciales no se traducen automáticamente.

## 3. Precios y monedas

- Los importes se guardan como `DECIMAL(18,4)` y se manipulan con cadenas decimales y `Brick\Math`, nunca con float.
- Cada producto guarda la moneda en la que se expresa su precio (`PYG`, `USD` o `BRL`).
- PYG usa 0 decimales; USD y BRL usan 2. El formato respeta los separadores del idioma activo.
- Las tasas de cambio se registran por par (`from` → `to`) con fecha de vigencia. Se usa la más reciente hasta la fecha de operación.
- Si solo existe la tasa inversa, el servicio calcula la recíproca con 12 decimales de precisión intermedia.
- `CurrencyService::convert()` devuelve una cadena decimal con 4 decimales por defecto y redondeo `HalfUp`.

## 4. Cálculo de adicionales

`ProductPricingService::calculate()`:

1. Carga solo adicionales disponibles y pertenecientes a grupos del producto.
2. Rechaza opciones de otros productos.
3. Valida mínimo y máximo por grupo.
4. Suma los ajustes al precio base con decimales.
5. Devuelve `base`, `adjustments`, `total` y `formatted_total`.

Este servicio será usado por el POS de la Fase 03 al agregar líneas al ticket.

## 5. Métodos de pago

- Se seedan: efectivo, tarjeta, PIX, transferencia y otro.
- Cada método tiene código único, nombre traducible, tipo, icono, orden, estado y flag `requires_reference`.
- Pueden activarse o desactivarse desde el panel. No eliminan cobros registrados.
- Los tipos son `cash`, `card`, `pix`, `transfer` y `other`.

## 6. Stock

`stock_quantity`, `cost` y `unit` son opcionales. `track_inventory` es una política por producto; el MVP no bloquea la venta por falta de stock. La Fase 06 definirá los movimientos y devoluciones.

## 7. Seguridad

- Solo Administrador gestiona catálogo, tasas y métodos de pago.
- Gerente y otros roles pueden ver la vista previa, pero no modificarla.
- Las acciones sensibles se registran en auditoría con `catalog.changed` y descripción del objeto.
- Las imágenes se validan por MIME real y tamaño máximo.

## 8. Datos de ejemplo

`DemoCatalogSeeder` carga categorías y platos coreanos de ejemplo solo en desarrollo. No se ejecuta desde `DatabaseSeeder` en producción.
