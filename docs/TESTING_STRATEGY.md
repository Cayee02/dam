# Estrategia de pruebas

Estado actual: 261 pruebas automatizadas (Unit y Feature) ejecutadas con `php artisan test`, 1018 aserciones, 0 fallos. Las pruebas de hardware, impresión, dominio real y tablet siguen pendientes y se registran en `docs/PRUEBAS_REALES.md`.

## Pirámide
1. Unit tests: reglas de dinero, estados, redondeo, permisos y transiciones.
2. Feature tests: endpoints, Livewire, transacciones y autorización.
3. Integration tests: Redis/queues/Reverb, Print Bridge, proveedores sandbox.
4. E2E: flujos críticos en browser/tablet.
5. Manual hardware tests: impresoras, cajón, tablets y red real.

## Casos obligatorios

### Instalación única y autorización
- No existen tablas `tenants` ni columnas `tenant_id`.
- Un usuario sin permiso no accede a configuración, usuarios ni auditoría.
- Un usuario inactivo no puede iniciar sesión ni conservar una sesión activa.
- Los recursos y archivos se validan contra el rol/permiso del usuario en servidor.
- Los jobs, exports y archivos usan la configuración de la única instalación.

### Pedido
- Agregar artículo captura precio snapshot.
- Reintento de agregar con misma key no duplica.
- Dos mozos modifican simultáneamente: conflicto controlado.
- Nueva comanda solo contiene delta.
- Cancelación conserva historial.

### Moneda
- Conversión y redondeo por escala.
- Tasa histórica no cambia.
- Pagos multimoneda concilian.
- Vuelto y diferencias se calculan correctamente.

### Caja/pagos
- Pago duplicado rechazado/idempotente.
- Suma de pagos no supera saldo salvo flujo autorizado.
- Reembolso no supera pago original.
- Cierre compara esperado y contado por moneda.

### PWA
- Borrador offline no aparece como pedido confirmado.
- Reconexión no duplica.
- Sesión revocada no sincroniza.
- Conflicto no sobrescribe datos.

### Cocina/impresión
- Reintento de job no duplica impresión lógica.
- Impresora desconectada conserva job.
- Reimpresión crea evento separado.
- Ticket de estación no incluye artículos de otra estación.

### Fiscal
- Sandbox: aceptación, rechazo, timeout, estado desconocido, consulta y conciliación.
- Emisión idempotente.
- Secretos no aparecen en logs.

## Fase 16 — guards automáticos

Además de los casos funcionales, se ejecutan verificaciones de regresión para:

- **Seguridad** (`SecurityHardeningTest`): sin tenancy, archivos privados no servidos, rate limit del portal, QR revocado, sesión de inactivo cerrada, auditoría sin secretos y permisos por rol.
- **Preparación móvil** (`MobileReadinessTest`): viewport con `viewport-fit=cover`, manifiesto por mesa y metadatos PWA, service worker del portal, objetivos táctiles declarados, `prefers-reduced-motion`, POS con polling y enlace seguro al PDF.

Estas pruebas verifican marcado, configuración y reglas del servidor. **No sustituyen** la prueba táctil en tablet, la instalación de la PWA en Chrome/Safari ni la impresión térmica real.

## Impresión

`tests/Feature/PrintLocalizationTest.php` verifica que las tres vistas térmicas impriman platos y etiquetas en ES/KO, que papel/fuente/copias/toggles se respeten, que el snapshot sirva de respaldo y que el modo UTF-8 de ESC/POS sea opcional. `tests/Feature/CashOrdersPrintTest.php` comprueba que las cuentas saldadas ofrezcan comprobante y ticket de compra, que las pendientes sólo puedan cobrarse y que el ticket rechace saldos abiertos. El hardware con fuente coreana sigue pendiente de prueba real.

## Páginas de error

`tests/Feature/ErrorPagesTest.php` comprueba que 403, 404, 419, 429, 500 y 503 muestren la identidad del restaurante y textos ES/EN/KO, sin los mensajes genéricos de Laravel ni datos de la excepción. También verifica que el portal explique el QR inválido, que los invitados vean "Iniciar sesión" y el personal "Volver al inicio", que las peticiones JSON sigan siendo JSON y que los botones tengan 48 px. Los códigos HTTP y los permisos no se modifican.

## Calidad de salida
Registrar comandos, entorno, cantidad de pruebas, fallos, cobertura de áreas críticas y pruebas manuales pendientes. No reportar “todo correcto” si hardware/proveedor no fue probado.
