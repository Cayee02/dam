# Arquitectura técnica

## 1. Modelo de despliegue

Aplicación web Laravel de instalación individual. Una instalación representa un restaurante y utiliza una base de datos propia. Se accede mediante dominio/subdominio con HTTPS.

No implementar tenant resolver, `tenant_id`, base compartida entre restaurantes ni servicios centrales SaaS.

## 2. Estilo arquitectónico

Monolito modular sencillo. Módulos lógicos:
- Setup y Settings
- Users y Access
- Catalog
- Dining (áreas y mesas)
- Orders
- Kitchen
- Cash y Payments
- Inventory (opcional)
- Reports
- Fiscal

Los módulos comparten la misma aplicación y base de datos. No separar en microservicios.

## 3. Stack

- Laravel 13 / PHP compatible.
- Livewire 4 + Volt.
- Bootstrap 5 y componentes propios.
- MySQL 8/InnoDB.
- PWA con Manifest, Service Worker e IndexedDB.
- Jobs/queues solo donde aporten valor; el sistema debe funcionar con una configuración de hosting razonable.
- Tiempo real opcional: polling o broadcasting según el hosting.
- Pruebas Pest/PHPUnit.

Versiones instaladas en la Fase 01: Laravel 13.44, Livewire 4.4, Volt 1.11, Bootstrap 5.3, Vite 8, PHP 8.3 y MySQL 8.4. Verificar siempre compatibilidad oficial antes de actualizar dependencias.

Estructura actual: módulos lógicos en `app/Models`, `app/Enums`, `app/Services`, `app/Http/Middleware`, `app/Console/Commands` y componentes Volt en `resources/views/livewire`. No hay capas abstractas innecesarias ni tenants.

## 4. Despliegue

- Un `.env` por instalación.
- Una base de datos por instalación.
- Dominio y HTTPS propios.
- Storage privado/local o compatible S3.
- Backups automatizados.
- Cron de Laravel cuando sea necesario.
- Cola configurable; evitar hacer Redis obligatorio.
- Instalación y actualización documentadas.

## 5. UI

Panel administrativo con sidebar. POS separado y optimizado para táctil:
- Desktop/tablet horizontal: ticket de mesa en panel izquierdo y catálogo en panel derecho.
- Tablet vertical/móvil: selector de pestaña Ticket/Catálogo o paneles apilados.
- Cocina: pantalla dedicada de alto contraste.
- Caja: resumen claro y acciones de cobro grandes.

## 6. Persistencia y consistencia

- Transacciones DB para enviar pedidos, registrar pagos y devoluciones.
- DECIMAL para importes.
- Snapshots históricos de producto/precio/moneda/impuesto.
- Identificadores únicos para evitar duplicados en operaciones reintentadas.
- Auditoría de acciones sensibles.
- Eventos/jobs después del commit cuando corresponda.

## 7. Impresión

Primera versión: vista de impresión HTML/CSS compatible con navegador y diálogo de impresión. Probar impresoras térmicas reales y sus drivers.

No prometer impresión silenciosa en todos los navegadores. Como mejora futura, evaluar agente local/bridge o impresión de red. KDS permanece como respaldo si falla la impresora.

## 8. Offline

Offline limitado. Cachear recursos estáticos y permitir borradores locales claramente marcados. No procesar pagos, cierre de caja ni emisión fiscal sin conexión en MVP.

## 9. Seguridad

Autenticación, políticas y roles simples; HTTPS; CSRF; validación; rate limiting; logs sin secretos; protección de archivos; backups y actualización de dependencias.
