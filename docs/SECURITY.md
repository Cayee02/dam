# Seguridad

## Modelo
Instalación individual con base de datos propia. No hay aislamiento entre tenants porque no existen tenants. La seguridad se aplica entre usuarios y roles dentro de una instalación.

## Controles
- HTTPS obligatorio en producción.
- Hash de contraseñas con mecanismos nativos de Laravel.
- CSRF, validación server-side, rate limiting y sesiones seguras.
- Policies/Gates para acciones sensibles.
- Roles iniciales simples: Administrador, Cajero, Mozo, Cocina y Gerente opcional.
- Validar pertenencia de cada recurso a la instalación y permisos del usuario.
- Restringir acceso a archivos y reportes.
- Validar MIME real, tamaño y extensión de imágenes.
- No exponer `.env`, logs, backups ni archivos privados.
- No guardar PAN completo, CVV ni secretos en logs.
- Las vistas de error (`resources/views/errors/`) muestran texto propio del sistema y nunca el mensaje de la excepción, rutas internas ni stack traces; los detalles quedan sólo en los logs.
- Límites de peticiones por contexto (`RateLimiter::for` en `AppServiceProvider`): el portal público usa `portal` (60/min por IP + código de mesa, no sólo por IP) y las exportaciones de reportes usan `exports` (10/min por usuario). El login mantiene su propio límite manual por email + IP.
- Subida de archivos: `config/livewire.php` restringe el almacenamiento temporal a `jpg,jpeg,png,webp,pdf` hasta 100 MB (antes aceptaba cualquier extensión); cada formulario aplica además su propio límite de tamaño por campo.
- Certificados/credenciales fiscales fuera del repositorio.
- Registrar actor y fecha para anulaciones, devoluciones, descuentos y cierres. Anulaciones y devoluciones exigen motivo; los descuentos lo guardan cuando se informa.
- Backups cifrados cuando sea posible y pruebas de restauración.
- Mantener dependencias actualizadas.

## Offline / PWA

- El service worker solo cachea recursos estáticos; no guarda páginas privadas ni respuestas con datos de pedidos, pagos o caja.
- Los pagos, cierres de caja y envíos a cocina requieren conexión en el MVP.
- Los borradores locales se guardan solo en IndexedDB del dispositivo y se marcan como NO enviados al servidor.
- No se sincronizan automáticamente para evitar duplicar comandas o cobros.
- No se almacenan tarjetas, CVV, tokens ni secretos en IndexedDB.

## Verificación automatizada (Fase 16)

Controles comprobados por `tests/Feature/SecurityHardeningTest.php` y `tests/Feature/MobileReadinessTest.php`:

- No existen tablas `tenants` ni columnas `tenant_id`: la instalación es individual.
- `.env`, `composer.json` y archivos de `storage/framework` no se sirven por el router (403/404).
- Las seis rutas públicas del portal conservan `throttle:60,1`.
- Un QR revocado deja de abrir el portal **y** su manifiesto (404).
- Un usuario desactivado pierde la sesión en la siguiente petición.
- `AuditLogger` elimina `password`, `token`, `_token` y claves sensibles antes de guardar.
- Administración, usuarios, auditoría y analítica digital devuelven 403 para mozo y cajero.
- La subida del menú PDF está restringida a PDF y el enlace usa `rel="noopener noreferrer"`.

## Pendiente de entorno real

- Cabeceras de seguridad y CSP en el servidor.
- HTTPS y renovación de certificado.
- Permisos de archivos y backups cifrados con restauración probada.
- Revisión manual de que ningún log de producción contenga secretos.

Estos puntos se registran en `docs/CHECKLIST_PRODUCCION.md` y `docs/PRUEBAS_REALES.md`; no se dan por completos sin evidencia.

## Instalación
El instalador debe protegerse contra uso repetido. No dejar credenciales por defecto. El primer administrador debe crear contraseña segura.
