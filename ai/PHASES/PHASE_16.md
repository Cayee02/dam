# Fase 16 — Seguridad, pruebas móviles y documentación final

## Objetivo
Cerrar el ciclo de implementación con verificaciones automáticas de seguridad y preparación móvil, y dejar la documentación operativa lista para el despliegue y el piloto.

## Estado
**Implementación y verificaciones automáticas completadas.** La fase queda **abierta** hasta completar la evidencia real de hardware, dominio, PWA en tablets y piloto (`docs/PRUEBAS_REALES.md`), igual que la Fase 09.

## Seguridad verificada

`tests/Feature/SecurityHardeningTest.php`:

- Sin `tenants` ni `tenant_id` en ninguna tabla.
- `.env`, `composer.json` y archivos de `storage/framework` no se sirven (403/404).
- `throttle:60,1` presente en las seis rutas públicas del portal.
- QR revocado → 404 en portal y en manifiesto.
- Usuario inactivo → sesión cerrada en la siguiente petición.
- `AuditLogger` sanitiza contraseñas, tokens y claves sensibles.
- Mozo y cajero reciben 403 en ajustes, usuarios, auditoría y analítica.
- Subida del menú PDF restringida a PDF, con enlace `rel="noopener noreferrer"`.

## Preparación móvil verificada

`tests/Feature/MobileReadinessTest.php`:

- Portal con viewport `viewport-fit=cover`, theme-color, manifiesto por mesa y metadatos de instalación.
- Service worker exclusivo del portal y página `offline.html`; no cachea pedidos ni pagos.
- Objetivos táctiles declarados (44–56 px), reglas responsive y `prefers-reduced-motion`.
- POS con tarjetas de mesa y polling; dashboard con sidebar para tablet.
- Enlace del PDF abre en pestaña nueva de forma segura.

> Estas pruebas validan marcado, configuración y servidor. **No** sustituyen la interacción táctil real ni la instalación de la PWA en dispositivos.

## Documentación final

- `docs/SECURITY.md`: controles verificados y pendientes de entorno real.
- `docs/TESTING_STRATEGY.md`: estado actual y guards de la Fase 16.
- `docs/PRUEBAS_REALES.md`: nuevas filas de QR, portal, PDF, PWA, atención y analítica; criterio de cierre sin cambios.
- `docs/CHECKLIST_PRODUCCION.md`: checklist de Smart Dining para despliegue y piloto.
- `ai/ACTIVE_PHASE.md`, `ROADMAP.md`, `CHANGELOG.md` y `README.md` actualizados.

## Fuera de alcance

- Cabeceras CSP y hardening de servidor: dependen del hosting.
- Certificados, backups cifrados y restauración real: evidencia pendiente.
- Facturación fiscal: sigue deshabilitada hasta homologación DNIT y validación profesional.

## Verificación

```
php artisan test                  # 243 pruebas, 909 aserciones, 0 fallos
php vendor/bin/pint --test
npm run build
php artisan app:preflight
```
