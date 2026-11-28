# Checklist de producción — Leo Restaurant

Usar antes del primer despliegue real y después de cada actualización importante.

## 1. Verificación automática

```powershell
php artisan app:preflight
```

Si se ejecutaron pruebas con la configuración cacheada, limpiar primero la caché: `php artisan optimize:clear`. De lo contrario `APP_ENV=testing` de `phpunit.xml` puede ser ignorado, las pruebas usan la base real y el middleware CSRF no se desactiva.

La orden comprueba:

- APP_KEY configurada.
- Conexión a base de datos.
- Tablas principales.
- Enlace de almacenamiento.
- Assets compilados.
- Directorios escribibles.
- Métodos de pago y estaciones cargadas.
- Administrador activo.
- APP_DEBUG desactivado en producción.
- Estado del adaptador fiscal (debe estar deshabilitado).

## 2. Servidor y dominio

- [ ] Dominio o subdominio propio configurado.
- [ ] Document root apuntando a `public/`.
- [ ] HTTPS activo y certificado vigente.
- [ ] Redirección HTTP → HTTPS.
- [ ] PHP 8.3+ y extensiones requeridas.
- [ ] `php artisan config:cache`, `route:cache` y `view:cache` ejecutados.
- [ ] `public/hot` eliminado si no se usa `npm run dev`.
- [ ] Cabeceras de seguridad y CSP revisadas si aplica.

## 3. Base de datos

- [ ] Base de datos propia para esta instalación, con `utf8mb4_unicode_ci`.
- [ ] Usuario de base de datos sin privilegios de root.
- [ ] Migraciones aplicadas desde cero al menos una vez en staging.
- [ ] Backup inicial descargado y guardado fuera del servidor.
- [ ] Prueba de restauración ejecutada.

## 4. Configuración de la aplicación

- [ ] `.env` de producción con `APP_ENV=production` y `APP_DEBUG=false`.
- [ ] `APP_URL` igual al dominio real.
- [ ] `APP_TIMEZONE` correcta (por ejemplo `America/Asuncion`).
- [ ] Correo SMTP configurado y probado.
- [ ] Nombre comercial, logo, colores, idioma y moneda base configurados.
- [ ] Métodos de pago revisados.
- [ ] Tasas de cambio cargadas si se cobra en más de una moneda.
- [ ] Estaciones de cocina creadas.
- [ ] Inventario activado solo si el restaurante lo usará.
- [ ] Notificaciones configuradas (posición y duración).
- [ ] Adaptador fiscal deshabilitado (`FISCAL_ENABLED=false`).

## 5. Usuarios y roles

- [ ] Al menos un administrador activo.
- [ ] Contraseña del administrador cambiada tras la instalación.
- [ ] Usuarios de mozo, cajero y cocina creados con su rol correcto.
- [ ] Usuarios innecesarios desactivados.
- [ ] Sesión cerrada en tablets compartidas.

## 6. Operación

- [ ] Salones y mesas creados con capacidad real.
- [ ] Productos y categorías cargados con fotos.
- [ ] Impresoras térmicas probadas en 58/80 mm.
- [ ] KDS probado en tablet horizontal y vertical.
- [ ] Turno de caja abierto y cerrado correctamente.
- [ ] Pago de prueba registrado y conciliado.
- [ ] Precuenta no fiscal identificada en impresión.
- [ ] Devolución de prueba con motivo y reembolso.
- [ ] Reportes revisados y conciliados.

## 7. PWA

- [ ] Manifest accesible en `/manifest.webmanifest`.
- [ ] Iconos 192/512 visibles.
- [ ] Service worker registrado.
- [ ] Instalación probada en Chrome/Android.
- [ ] Instalación probada en Safari/iPad.
- [ ] Página offline mostrada al perder conexión.
- [ ] Borradores locales marcados como no enviados.

## 8. Seguridad

- [ ] HTTPS obligatorio.
- [ ] Logs sin contraseñas, tokens, PAN ni CVV.
- [ ] `.env`, backups y certificados fuera del repositorio.
- [ ] Permisos de archivos revisados.
- [ ] Rate limit de login activo.
- [ ] Auditoría revisada.
- [ ] Usuarios inactivos no pueden entrar.

## 9. Respaldo y monitoreo

- [ ] Backup automático de base de datos programado.
- [ ] Backup de `storage/app/` programado.
- [ ] Restauración probada en entorno de prueba.
- [ ] Logs rotados y monitorizados.
- [ ] Cron de Laravel configurado si se usan tareas programadas.
- [ ] Plan de actualización y rollback documentado.

## 10. Piloto

- [ ] Servicio real con tablets y personal.
- [ ] Observaciones de UX recogidas.
- [ ] Fricciones corregidas.
- [ ] Manual entregado al equipo.
- [ ] Aprobación del restaurante.

## Smart Dining (Fases 10 a 16)

- [ ] Códigos QR generados e impresos en el soporte físico de cada mesa.
- [ ] QR revocado de prueba: deja de abrir el portal y su manifiesto.
- [ ] `public/menus/menu.pdf` presente en el despliegue y abrible desde `/mesa/{token}`.
- [ ] Si se reemplazó el PDF desde `/settings`, confirmar que el archivo nuevo quedó en `public/menus/`.
- [ ] `/settings/smart-dining` revisado: servicios habilitados y modalidad de pedidos elegida.
- [ ] Mensaje de bienvenida y portada configurados; firma Leo Systems según preferencia.
- [ ] Portal PWA instalable probado en Chrome/Android y Safari/iPad.
- [ ] Solicitudes de atención probadas con campana en el POS.
- [ ] `/reports/digital` revisado con datos reales del piloto.

## Rollback rápido

1. Activar mantenimiento: `php artisan down`.
2. Restaurar código a la versión anterior.
3. Restaurar base de datos desde el backup.
4. Restaurar `storage/app/` si hubo cambios de archivos.
5. `composer install --no-dev --optimize-autoloader`.
6. `npm ci && npm run build`.
7. Limpiar cachés: `php artisan optimize:clear` y `php artisan optimize`.
8. `php artisan up`.
9. Ejecutar `php artisan app:preflight`.

## Estado actual del proyecto

La verificación automática y la documentación están listas. Las pruebas de hardware, dominio real y piloto dependen del restaurante; ver [`PRUEBAS_REALES.md`](PRUEBAS_REALES.md).
