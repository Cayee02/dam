# Fase activa

## Estado: Fase 04 completada → preparar Fase 05

- Fase 00: completada. Ver `PHASE_00.md` y ADR-0003.
- Fase 01: completada. Ver `PHASE_01.md`.
- Fase 02: completada. Ver `PHASE_02.md`.
- Fase 03: completada. Ver `PHASE_03.md`.
- Fase 04: completada. Ver `PHASE_04.md`.
- Siguiente: Fase 05 — Caja, precuentas y pagos (`PHASE_05.md`).

## Antes de empezar la Fase 05

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md`, `docs/PAYMENT_SYSTEM.md`, `docs/ORDER_WORKFLOW.md`, `docs/MULTI_CURRENCY.md` y `docs/STATE_MACHINES.md`.
2. Confirmar reglas de redondeo, moneda recibida, vuelto y manejo de PIX/transferencias.
3. Definir quién puede autorizar descuentos y anulaciones.
4. No duplicar pagos por reintento: usar claves de idempotencia.
5. La precuenta es comercial y no fiscal; la factura fiscal sigue en Fase 08.

## Entorno local actual

- Base de desarrollo: `leo_restaurant_v2` (MySQL).
- Comandos:
  - `php artisan test`
  - `php artisan serve`
  - `npm run dev` / `npm run build`
  - `php artisan app:create-admin`
- Datos de ejemplo: `DemoCatalogSeeder`, `DemoDiningSeeder` y estaciones del `DatabaseSeeder`.
- Estaciones: Cocina (COC), Bar (BAR), Postres (POST).
- No guardar credenciales permanentes en este archivo ni en el repositorio.
