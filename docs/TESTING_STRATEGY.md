# Estrategia de pruebas

Estado Fase 05: 113 pruebas automatizadas (Unit y Feature) ejecutadas con `php artisan test`, 340 aserciones, 0 fallos. Las pruebas de hardware, impresión y tablet real siguen pendientes de las fases correspondientes.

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

## Calidad de salida
Registrar comandos, entorno, cantidad de pruebas, fallos, cobertura de áreas críticas y pruebas manuales pendientes. No reportar “todo correcto” si hardware/proveedor no fue probado.
