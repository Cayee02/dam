# Fase 02 — Catálogo, idiomas, monedas y métodos de pago (completada)

## Objetivo
Tener un catálogo traducible y visual, con precios decimales por moneda, adicionales configurables y métodos de pago gestionables, sin adelantar POS ni cobros.

## Tareas
- [x] CRUD de categorías con orden, visibilidad y traducciones.
- [x] CRUD de productos con imagen, precio por moneda, descripción, disponibilidad y orden.
- [x] Traducciones ES/EN/KO de categorías, productos, grupos y adicionales con fallback.
- [x] Adicionales y grupos de adicionales con mínimo/máximo y ajuste de precio.
- [x] Campos opcionales de stock, costo, unidad y control de inventario.
- [x] Tasas de cambio por par, vigencia, conversión inversa y probador.
- [x] CRUD simple de métodos de pago con tipos y referencia opcional.
- [x] Vista previa del catálogo con foto, nombre y precio.
- [x] Servicios de conversión y cálculo de adicionales con DECIMAL.

## Criterios de aceptación
- [x] Productos visibles en vista previa con foto, nombre y precio.
- [x] Fallback de idioma correcto (ES/EN/KO → idioma base).
- [x] Cálculos monetarios y de adicionales probados.
- [x] ROADMAP.md y CHANGELOG.md actualizados.

## Resultado
- 59 pruebas automatizadas, 178 aserciones, 0 fallos.
- Tablas nuevas: `translations`, `categories`, `products`, `modifier_groups`, `modifiers`, `modifier_group_product`, `exchange_rates`, `payment_methods`.
- Modelos y enums: `Category`, `Product`, `ModifierGroup`, `Modifier`, `ExchangeRate`, `PaymentMethod`, `PaymentMethodType`.
- Servicios: `CurrencyService`, `ProductPricingService`, `TranslationFormService`.
- Componentes Volt en `resources/views/livewire/catalog` y `resources/views/livewire/settings`.

## No incluido en esta fase
- Mesas, POS táctil, pedidos, cocina, impresión, pagos reales, devoluciones ni PWA.

Siguiente fase: `PHASE_03.md`.
