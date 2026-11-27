# Monedas

Monedas iniciales:
- PYG — Guaraní (Gs)
- USD — Dólar estadounidense ($)
- BRL — Real brasileño (R$)

Configurar moneda base de la instalación y tasas de cambio manuales. Guardar cada tasa con fecha, fuente opcional y usuario que la registró.

Los pedidos y pagos conservan moneda original, importe, tasa aplicada, importe convertido y regla de redondeo. No recalcular históricos cuando cambia una tasa.

Usar DECIMAL, nunca float. Confirmar reglas de decimales y redondeo por moneda antes de producción. Mostrar símbolo y código cuando sea necesario para evitar confusión.

## Implementado en Fase 01

- Enum `App\Enums\Currency` con escala por moneda: PYG 0 decimales, USD y BRL 2 decimales.
- Formato con `Brick\Math\BigDecimal` y redondeo `HalfUp`, sin conversión a float.
- Separadores fijos en toda la instalación: `.` para miles y `,` para decimales, sin importar el idioma de la interfaz. Así, `Gs. 1.000`, `$ 1,00` y `R$ 1,00` se muestran igual en ES, EN y KO.
- El perfil del restaurante guarda la moneda base.
- En la Fase 02 se implementan tasas manuales por par en `exchange_rates`, con vigencia y conversión inversa automática.
- En `/settings/exchange-rates` las cotizaciones se cargan con dos tarjetas principales: **Dólar → Guaraní** y **Real → Guaraní**. Cada tarjeta muestra en vivo cuánto valen 100 unidades de la moneda extranjera y la tasa inversa. El panel **Otras monedas y conversiones** conserva el formulario general y el probador.
- Cada producto guarda la moneda en que se expresa su precio; la vista previa la formatea con el idioma activo.
- El servicio `CurrencyService` convierte con `BigDecimal` y redondeo `HalfUp`, sin float.
- En la Fase 05 cada pago guarda moneda recibida, tasa aplicada e importe convertido a la moneda del pedido.
- El vuelto se calcula en la moneda recibida; la conciliación del saldo usa siempre la moneda del pedido con DECIMAL.

## Cantidades

Las cantidades se guardan con `DECIMAL(18,4)` para permitir fracciones, pero se muestran sin ceros sobrantes mediante `App\Support\Quantity`: `1.0000` → `1`, `2.5000` → `2.5`, `100.0000` → `100`. Aplica al ticket, cocina, caja, inventario, reportes, impresión y exportación CSV.

## Cobro en efectivo multi-moneda

El checkout muestra tres campos de efectivo recibido (PYG, USD y BRL) al seleccionar el método **Efectivo**, junto al saldo pendiente y su equivalente en cada moneda. No hace falta elegir la moneda antes de escribir.

`PaymentService::confirmCashBundle()` procesa los tres importes en una sola transacción:

- convierte cada entrega a la moneda del pedido con la tasa vigente, guardada en `exchange_rate`;
- aplica el saldo en orden PYG → USD → BRL;
- calcula el vuelto en la moneda de cada entrega;
- crea un pago por moneda con idempotencia propia y actualiza el estado del pedido si se salda.

Los métodos no efectivos siguen usando un único importe y moneda, con `received_amount` y vuelto.
