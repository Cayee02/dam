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
- Certificados/credenciales fiscales fuera del repositorio.
- Registrar actor, fecha y motivo para anulaciones, devoluciones, descuentos y cierres.
- Backups cifrados cuando sea posible y pruebas de restauración.
- Mantener dependencias actualizadas.

## Instalación
El instalador debe protegerse contra uso repetido. No dejar credenciales por defecto. El primer administrador debe crear contraseña segura.
