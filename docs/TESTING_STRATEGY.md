# Estrategia de pruebas

Estado actual: 294 pruebas automatizadas (Unit y Feature) ejecutadas con `php artisan test`, 1201 aserciones, 0 fallos. Las pruebas de hardware, impresión, dominio real y tablet siguen pendientes y se registran en `docs/PRUEBAS_REALES.md`.

## N+1 y rendimiento

`Model::preventLazyLoading()` está activo en local y pruebas (`AppServiceProvider`, nunca en producción): cualquier relación Eloquent accedida sin eager loading rompe la prueba correspondiente al instante. `tests/Feature/NPlusOneSafetyTest.php` además fija el número de consultas de las páginas de mayor tráfico (mesas del POS, tablero de cocina, cobro) al crecer la cantidad de mesas/comandas/pagos, para detectar consultas batched que no son relaciones Eloquent (como el aviso de atención por mesa) y que `preventLazyLoading()` no puede ver por sí solo.

**Límite importante de `preventLazyLoading()` (descubierto en producción, 3.4.22):** Eloquent sólo activa esta protección en colecciones de **2 o más** modelos (`Builder::hydrate()`); una sola fila (`find`, `first`, `findOrFail`) nunca la dispara, aunque igual ejecute la consulta extra en silencio. Por eso una prueba que crea un solo registro (un pago, un pedido) nunca detecta un acceso sin eager loading sobre ese registro, aunque el mismo código sí rompa en producción con dos o más filas en pantalla. Al escribir pruebas para listas y reportes, crear siempre **al menos 2 filas** del modelo relevante para que la protección se ejerza de verdad.

## Integración continua

`.github/workflows/ci.yml` corre en cada push y pull request a `main`, sobre SQLite y sin servicios externos (sin Redis ni MySQL): estilo (`pint --test`), suite completa (`php artisan test`), build de assets (`npm run build`) y un smoke test de instalación desde cero (migrar, sembrar, `storage:link`, crear un administrador y `php artisan app:preflight`). Este último paso existe para detectar una migración o seeder roto antes de que llegue a una instalación real; no reemplaza las pruebas con hardware de `docs/PRUEBAS_REALES.md`.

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

## Concurrencia y dinero

`tests/Feature/ConcurrencySafetyTest.php` verifica que `CancellationService` y `RefundService` bloqueen la fila relevante (`lockForUpdate`) dentro de su transacción: una segunda cancelación sobre una línea ya cancelada no devuelve stock de nuevo, y un segundo reembolso parcial no puede superar el importe cobrado por el pago. `tests/Feature/DigitalOrderTest.php` cubre que `DigitalOrderService::submit()` bloquea la sesión de mesa antes de revisar duplicados, así dos envíos casi simultáneos del mismo carrito no crean pedidos ni comandas duplicadas.

## Impresión

`tests/Feature/PrintLocalizationTest.php` verifica que las tres vistas térmicas impriman platos y etiquetas en ES/KO, que papel/fuente/copias/toggles se respeten, que el snapshot sirva de respaldo y que el modo UTF-8 de ESC/POS sea opcional. `tests/Feature/CashOrdersPrintTest.php` comprueba que las cuentas saldadas ofrezcan comprobante y ticket de compra, que las pendientes sólo puedan cobrarse y que el ticket rechace saldos abiertos. El hardware con fuente coreana sigue pendiente de prueba real.

## Páginas de error

`tests/Feature/ErrorPagesTest.php` comprueba que 403, 404, 419, 429, 500 y 503 muestren la identidad del restaurante y textos ES/EN/KO, sin los mensajes genéricos de Laravel ni datos de la excepción. También verifica que el portal explique el QR inválido, que los invitados vean "Iniciar sesión" y el personal "Volver al inicio", que las peticiones JSON sigan siendo JSON y que los botones tengan 48 px. Los códigos HTTP y los permisos no se modifican.

## Calidad de salida
Registrar comandos, entorno, cantidad de pruebas, fallos, cobertura de áreas críticas y pruebas manuales pendientes. No reportar “todo correcto” si hardware/proveedor no fue probado.
