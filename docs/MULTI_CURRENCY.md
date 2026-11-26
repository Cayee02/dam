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
- Separadores por idioma: `.`/`,` en español y portugués, `,`/`.` en inglés y coreano.
- El perfil del restaurante guarda la moneda base.
- En la Fase 02 se implementan tasas manuales por par en `exchange_rates`, con vigencia y conversión inversa automática.
- Cada producto guarda la moneda en que se expresa su precio; la vista previa la formatea con el idioma activo.
- El servicio `CurrencyService` convierte con `BigDecimal` y redondeo `HalfUp`, sin float.
- En la Fase 05 cada pago guarda moneda recibida, tasa aplicada e importe convertido a la moneda del pedido.
- El vuelto se calcula en la moneda recibida; la conciliación del saldo usa siempre la moneda del pedido con DECIMAL.
