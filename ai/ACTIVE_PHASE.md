# Fase activa

## Estado: Fase 02 completada → preparar Fase 03

- Fase 00: completada. Ver `PHASE_00.md` y ADR-0003.
- Fase 01: completada. Ver `PHASE_01.md`.
- Fase 02: completada. Ver `PHASE_02.md`.
- Siguiente: Fase 03 — Salones, mesas y POS táctil (`PHASE_03.md`).

## Antes de empezar la Fase 03

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md`, `docs/BUSINESS_RULES.md`, `docs/STATE_MACHINES.md`, `docs/UI_UX_GUIDELINES.md` y `design/SCREEN_LAYOUTS.md`.
2. Confirmar con el restaurante cantidad de salones, mesas y capacidad por mesa.
3. Revisar el catálogo cargado y las tasas antes de mostrar precios en el POS.
4. Presentar un plan breve antes de crear sesiones de mesa o líneas de pedido.
5. Mantener el ticket a la izquierda y el catálogo a la derecha en tablet horizontal.

## Entorno local actual

- Base de desarrollo: `leo_restaurant_v2` (MySQL).
- Comandos:
  - `php artisan test`
  - `php artisan serve`
  - `npm run dev` / `npm run build`
  - `php artisan app:create-admin`
- Datos de ejemplo coreanos cargados con `php artisan db:seed --class=DemoCatalogSeeder` (solo desarrollo).
- No guardar credenciales permanentes en este archivo ni en el repositorio.
