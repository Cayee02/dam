# ADR-0007 — Adaptador fiscal aislado y deshabilitado

- Estado: Aprobado
- Fecha: 2026-11-26
- Relacionado: Fase 08, `docs/SIFEN_INTEGRATION.md`

## Contexto

La facturación electrónica paraguaya (SIFEN/e-Kuatia) requiere documentación oficial vigente, certificados, homologación y validación de un profesional tributario. No existe aún esa validación para esta instalación.

## Decisión

- Definir una interfaz `App\Contracts\Fiscal\FiscalAdapter` con dos operaciones: `enabled()` e `issue(Order $order)`.
- Registrar por defecto `DisabledFiscalAdapter`, que siempre devuelve `enabled() === false` y lanza una excepción si se intenta emitir.
- No inventar endpoints, XML, CDC, firma, numeración, estados fiscales ni reglas de contingencia.
- Mantener el adaptador fuera de pedidos, cocina, caja y precuenta.
- La precuenta sigue siendo un documento comercial no fiscal.

## Consecuencias

- La operación del restaurante funciona sin módulo fiscal.
- Habilitar emisión requiere: lectura íntegra de fuentes DNIT, decisión sobre proveedor/certificado, implementación de un adaptador concreto, homologación y validación profesional.
- Ninguna pantalla promete factura electrónica mientras el adaptador esté deshabilitado.
