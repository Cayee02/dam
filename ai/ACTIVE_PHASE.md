# Fase activa

## Estado: Fase 16 — SEGURIDAD Y DOCUMENTACIÓN FINAL (software listo, evidencia real pendiente)

- Fase 10: códigos QR seguros por mesa, administración, PNG y PDF (`ai/PHASES/PHASE_10.md`).
- Fase 11: portal público con bienvenida y menú digital reutilizando el catálogo (`ai/PHASES/PHASE_11.md`).
- Fase 12: carrito y pedidos digitales con modalidad de confirmación o envío directo (`ai/PHASES/PHASE_12.md`).
- Fase 13: solicitudes de atención y panel del personal (`ai/PHASES/PHASE_13.md`).
- Fase 14: PWA del cliente, firma configurable y pantalla `/settings/smart-dining` (`ai/PHASES/PHASE_14.md`).
- Vista de consumo del cliente en `/mesa/{token}/cuenta` con totales en PYG/USD/BRL.
- Fase 15: eventos digitales reales y reporte `/reports/digital` (`ai/PHASES/PHASE_15.md`).
- Fase 16: guards automáticos de seguridad y preparación móvil, documentación final (`ai/PHASES/PHASE_16.md`).
- Páginas de error propias (403/404/419/429/500/503) con identidad del restaurante y textos ES/EN/KO; sin mensajes del framework ni datos de excepción.
- Impresión térmica bilingüe ES/KO y parámetros de `/settings/sales-print` aplicados a comprobante, precuenta y comanda; UTF-8 en ESC/POS es opcional y depende del hardware.
- Fases 10 a 16 de Smart Dining: implementación y pruebas automáticas completadas; queda evidencia de tablet, impresoras, dominio y piloto.
- Fase 09 sigue con validación real pendiente; no se da por cerrada.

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
