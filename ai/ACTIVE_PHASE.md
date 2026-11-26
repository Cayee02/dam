# Fase activa

## Estado: Fase 08 completada → preparar Fase 09

- Fases 00 a 08: completadas. Ver `ai/PHASES/`.
- Siguiente: Fase 09 — Pruebas, instalación y lanzamiento (`PHASE_09.md`).

## Antes de empezar la Fase 09

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md`, `docs/TESTING_STRATEGY.md`, `docs/INSTALLATION.md` y `docs/SECURITY.md`.
2. Probar flujo completo en tablet real, horizontal y vertical.
3. Probar impresoras térmicas reales, tamaños de papel y el diálogo de impresión.
4. Verificar HTTPS, backups, restauración, permisos por rol y logs sin secretos.
5. No habilitar facturación fiscal sin homologación DNIT y validación profesional.

## Entorno local actual

- Base de desarrollo: `leo_restaurant_v2` (MySQL).
- Comandos:
  - `php artisan test`
  - `php artisan serve`
  - `npm run dev` / `npm run build`
  - `php artisan app:create-admin`
  - `php scripts/generate-pwa-icons.php`
- Reportes: `/reports`, `/reports/sales`, `/reports/cash`.
- Fiscal: adaptador deshabilitado por defecto (`FISCAL_ENABLED=false`).
- No guardar credenciales ni certificados fiscales en este archivo ni en el repositorio.
