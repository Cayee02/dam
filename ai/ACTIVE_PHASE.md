# Fase activa

## Estado: Fase 05 completada → preparar Fase 06

- Fases 00 a 05: completadas. Ver `ai/PHASES/`.
- Siguiente: Fase 06 — Cancelaciones, devoluciones e inventario básico (`PHASE_06.md`).

## Antes de empezar la Fase 06

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md`, `docs/REFUNDS.md`, `docs/BUSINESS_RULES.md` y `docs/STATE_MACHINES.md`.
2. Definir quién puede anular líneas, devolver platos y autorizar reembolsos.
3. Confirmar si el stock se ajusta automáticamente o según política del producto.
4. No borrar líneas enviadas ni pagos confirmados: registrar cancelación/devolución con motivo.
5. Un reembolso nunca puede superar el pago original.

## Entorno local actual

- Base de desarrollo: `leo_restaurant_v2` (MySQL).
- Comandos:
  - `php artisan test`
  - `php artisan serve`
  - `npm run dev` / `npm run build`
  - `php artisan app:create-admin`
- Datos de ejemplo: catálogo, mesas y estaciones cargados en desarrollo.
- No guardar credenciales permanentes en este archivo ni en el repositorio.
