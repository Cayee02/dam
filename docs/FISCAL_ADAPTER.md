# Adaptador fiscal — diseño y límites

## Estado actual

El adaptador fiscal está **deshabilitado**. La interfaz `App\Contracts\Fiscal\FiscalAdapter` existe para separar la futura integración del resto del sistema, pero la implementación registrada es `DisabledFiscalAdapter`.

No se emiten documentos tributarios. La precuenta de caja es comercial y no fiscal.

## Contrato

```php
interface FiscalAdapter
{
    public function enabled(): bool;
    public function issue(Order $order): FiscalResult;
}
```

`FiscalResult` expone `status`, `reference` y `message`, sin asumir campos propios de SIFEN.

## Reglas obligatorias antes de implementar un adaptador real

1. Leer íntegramente el manual técnico vigente de DNIT y verificar su versión.
2. Confirmar obligatoriedad, RUC, timbrado y ambiente (homologación/producción) con un profesional tributario.
3. Definir proveedor de certificados y mantener credenciales fuera del repositorio.
4. Implementar el adaptador concreto en `app/Services/Fiscal/`, sin mezclarlo con pedidos o caja.
5. Registrar solicitudes y respuestas sanitizadas, con identificador de correlación y sin secretos en logs.
6. Probar aceptación, rechazo, timeout, estado desconocido, consulta y conciliación en homologación.
7. Definir contingencia según normativa; no asumir que cualquier venta puede quedar pendiente.
8. Habilitar `FISCAL_ENABLED=true` y seleccionar el adaptador solo después de la validación.

## Fuentes

Ver `docs/SIFEN_SOURCES.md`. No usar blogs ni ejemplos de terceros como normativa.
