# SIFEN / e-Kuatia — alcance controlado

SIFEN no debe bloquear el desarrollo del POS básico. Es una fase posterior.

## Reglas
- Investigar documentación oficial DNIT vigente antes de implementar.
- Validar alcance con profesional tributario.
- Separar precuenta comercial y documento fiscal.
- Mantener integración fiscal en módulo/adaptador aislado.
- No inventar XML, CDC, firma, endpoints, numeración ni estados.
- Proteger certificados y claves fuera del repositorio.
- Registrar request/response sanitizados, estado y correlación.
- Implementar homologación y pruebas antes de producción.
- Diseñar contingencias según normativa; no asumir que cualquier venta puede quedar pendiente.

La operación de mesas, cocina y precuenta debe poder desarrollarse y probarse antes de habilitar emisión fiscal.

## Estado en Fase 08

- Existe solo el contrato `FiscalAdapter` y la implementación `DisabledFiscalAdapter`.
- `FISCAL_ENABLED=false` y `FISCAL_ADAPTER=disabled` por defecto.
- No se implementaron endpoints, XML, CDC, firma, numeración ni estados fiscales.
- Ver `docs/FISCAL_ADAPTER.md` y `docs/DECISIONS/ADR-0007-fiscal-adapter.md`.
