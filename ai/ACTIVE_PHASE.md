# Fase activa

## Estado: Fase 09 — SOFTWARE COMPLETADO · VALIDACIÓN REAL PENDIENTE

- Fases 00 a 08: completadas. Ver `ai/PHASES/`.
- Fase 09: software, documentación y checklist completados. Ver `ai/PHASES/PHASE_09.md`.
- Pendiente: pruebas con tablet/impresoras reales, dominio, respaldo en servidor y piloto. Ver `docs/PRUEBAS_REALES.md`.
- Catálogo real cargado desde `DAM MENU NOVO(A).pdf` (13 categorías, 74 platos, 62 fotos). Ver `docs/DAM_MENU_IMPORT.md`.
- Impresión configurable: ticket de ventas e impresoras de caja/cocina por IP con cola (`docs/PRINTING_SYSTEM.md`). Pendiente de prueba real con la Laimonton RP331A y definición de IP fija.

## Antes de pasar a producción

1. Ejecutar `php artisan app:preflight`.
2. Revisar `docs/CHECKLIST_PRODUCCION.md`.
3. Completar `docs/PRUEBAS_REALES.md` con evidencia.
4. No habilitar facturación fiscal sin homologación DNIT y validación profesional.
5. Mantener actualizados `docs/MANUAL.md` y `docs/GUIA_RAPIDA.md` si cambia la operación.

## Comandos útiles

- `php artisan test`
- `php artisan app:preflight`
- `php artisan app:create-admin`
- `php artisan serve`
- `npm run dev` / `npm run build`
- `php scripts/generate-pwa-icons.php`

No guardar credenciales ni certificados fiscales en este archivo ni en el repositorio.
