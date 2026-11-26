# Fase 08 — Reportes y SIFEN (completada)

## Objetivo
Ofrecer reportes operativos conciliados y dejar la integración fiscal aislada, sin habilitar emisión sin homologación.

## Tareas
- [x] Resumen diario: bruto, devoluciones, neto, pagos y pedidos pagados.
- [x] Ventas filtrables por fecha, producto, método de pago y usuario.
- [x] Resumen de caja por turno con arqueo por moneda.
- [x] Exportación CSV e impresión desde navegador.
- [x] Fuentes oficiales DNIT registradas y revisadas como pendientes de lectura íntegra.
- [x] Interfaz `FiscalAdapter` e implementación `DisabledFiscalAdapter`.
- [x] ADR-0007 y guía `docs/FISCAL_ADAPTER.md`.
- [x] 149 pruebas automatizadas, 438 aserciones, 0 fallos.

## Criterios de aceptación
- [x] Los reportes concilian pagos menos reembolsos con DECIMAL.
- [x] SIFEN no se habilita sin homologación, documentación oficial vigente y validación profesional.
- [x] La precuenta sigue siendo comercial y no fiscal.
- [x] ROADMAP.md y CHANGELOG.md actualizados.

## Resultado
- Servicio `ReportService`; componentes `reports.index`, `reports.sales` y `reports.cash`.
- Controlador `SalesExportController` con CSV UTF-8.
- Contratos `FiscalAdapter` y `FiscalResult`; `config/fiscal.php`.
- Gates `view-reports` y `view-cash-report`.

## Limitaciones
- No se implementó PDF nativo; se usa impresión del navegador y CSV.
- No se emite ningún documento tributario; el adaptador real queda pendiente de homologación.

Siguiente fase: `PHASE_09.md`.
