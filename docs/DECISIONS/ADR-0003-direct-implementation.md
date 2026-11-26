# ADR-0003 — Implementación directa, sin prototipo separado

- Estado: Aprobado
- Fecha: 2026-11-26
- Relacionado: Fase 00, Fase 01, Fase 03

## Contexto

La Fase 00 original proponía construir un prototipo navegable antes de implementar los módulos. El restaurante necesita avanzar sobre el sistema real y la documentación de diseño ya define los flujos, layouts y componentes principales. Mantener un prototipo separado duplicaría trabajo y podría divergir de la implementación.

## Decisión

Se implementa directamente el sistema Laravel real desde la Fase 01. La validación táctil se realizará sobre la implementación real en la Fase 03, usando tablet horizontal y vertical, sin mantener una aplicación de prototipo paralela.

Los wireframes y reglas de interacción quedan documentados en:

- `design/SCREEN_LAYOUTS.md`
- `design/COMPONENTS.md`
- `docs/UI_UX_GUIDELINES.md`
- `docs/ORDER_WORKFLOW.md`
- `docs/STATE_MACHINES.md`

## Consecuencias

- La Fase 00 se considera cerrada cuando los flujos, estados, roles y dudas críticas están documentados.
- El criterio de aceptación “prototipo navegable” se reemplaza por “implementación real revisable y wireframes documentados”.
- La prueba táctil formal se traslada a la Fase 03, cuando exista el POS real.
- No se crea una carpeta de prototipo ni una segunda base de código.
- Cualquier ajuste de UX detectado en la implementación se documenta y se aplica al sistema real.
