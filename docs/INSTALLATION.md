# Instalación y puesta en marcha

Leo Restaurant es una instalación individual: una base de datos, un dominio y una configuración por restaurante. No hay tenants ni panel central.

## 1. Requisitos

- PHP 8.3 o superior.
- Extensiones PHP: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `intl`, `zip`, `gd` (para imágenes).
- Composer 2.
- MySQL 8 / InnoDB.
- Node.js 20+ y npm (solo para compilar assets).
- Servidor web con document root en `public/` y HTTPS en producción.

## 2. Instalación local con Laragon

```powershell
# 1. Dependencias PHP
composer install

# 2. Entorno
copy .env.example .env
php artisan key:generate

# 3. Base de datos (ejemplo)
# Crear una base vacía con utf8mb4_unicode_ci, por ejemplo leo_restaurant_v2.
# Configurar DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env.

# 4. Esquema y datos iniciales
php artisan migrate --seed
# El seeder crea métodos de pago y estaciones Cocina/Bar/Postres.

# 5. Archivos públicos (logo)
php artisan storage:link

# 6. Frontend
npm install
npm run build

# PWA (opcional regenerar iconos con la marca por defecto)
php scripts/generate-pwa-icons.php

# 7. Primer administrador (no hay credenciales por defecto)
php artisan app:create-admin

# 8. Opcional en desarrollo: datos de ejemplo
php artisan db:seed --class=DemoCatalogSeeder
php artisan db:seed --class=DemoDiningSeeder
```

Para desarrollo con recarga de assets:

```powershell
npm run dev
php artisan serve
```

También se puede configurar un virtual host de Laragon apuntando a `C:\laragon\www\dam\public`.

## 3. Primer administrador

El comando `app:create-admin` solicita nombre, correo y contraseña de forma interactiva. La contraseña no se muestra en pantalla ni se guarda en el repositorio.

- No se crean usuarios administradores por defecto.
- El comando valida que el correo no exista.
- La contraseña debe cumplir la política mínima de Laravel (8 caracteres; se recomienda 12+).
- Si la instalación ya tiene administradores, el comando puede usarse para crear otro administrador de forma controlada.
- En producción, ejecutarlo por SSH y cambiar la contraseña inicial si fue compartida durante la puesta en marcha.

## 4. Configuración inicial desde el panel

1. Iniciar sesión con el administrador.
2. Ir a **Configuración**.
3. Completar nombre comercial, datos de contacto, RUC/razón social, logo, colores, idioma predeterminado, moneda base y zona horaria.
4. Guardar y verificar que el panel y la pantalla de login reflejen el branding.
5. Ir a **Usuarios** y crear las cuentas de cajero, mozo, cocina y gerente según corresponda.
6. Revisar **Auditoría** para confirmar que las acciones quedaron registradas.

## 5. Producción

Checklist mínimo:

```powershell
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
npm ci
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Configuración recomendada en `.env`:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://restaurante.example.com
APP_TIMEZONE=America/Asuncion
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=leo_restaurant
DB_USERNAME=leo_user
DB_PASSWORD=una_clave_larga_y_unica
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp
```

Requisitos de servidor:

- Document root en `public/`.
- HTTPS obligatorio.
- Permisos de escritura en `storage/` y `bootstrap/cache/`.
- Cron para `php artisan schedule:run` si se usan tareas programadas.
- Backups automáticos de base de datos y `storage/app/`.
- Correo configurado para recuperación de contraseña.
- `APP_KEY` propio y respaldado; no compartirlo entre instalaciones.

## 6. Actualizaciones

1. Respaldar base de datos y archivos.
2. Poner la aplicación en mantenimiento si corresponde.
3. Actualizar código y ejecutar `composer install --no-dev --optimize-autoloader`.
4. Ejecutar `php artisan migrate --force`.
5. Ejecutar `npm ci && npm run build`.
6. Limpiar y regenerar cachés: `php artisan optimize:clear` y luego `php artisan optimize`.
7. Verificar login, configuración, usuarios y auditoría.
8. Registrar la versión en `CHANGELOG.md`.

## 7. Seguridad operativa

- No usar `root` de MySQL para la aplicación.
- No exponer `.env`, logs, backups ni `storage/` directamente.
- No habilitar `APP_DEBUG` en producción.
- Revisar usuarios activos y roles periódicamente.
- No compartir contraseñas por chat ni dejarlas en el repositorio.
- Probar la restauración de backups, no solo su creación.
- Mantener PHP, Laravel, Composer y dependencias actualizados.

## 8. Problemas frecuentes

| Síntoma | Revisión |
|---|---|
| Error 500 al iniciar | `APP_KEY`, permisos de `storage/`, logs en `storage/logs/`. |
| No carga el logo | Ejecutar `php artisan storage:link` y revisar `APP_URL`. |
| No se puede iniciar sesión | Usuario activo, contraseña correcta, correo verificado por el administrador. |
| Estilos rotos o colores que no se aplican | Ejecutar `npm run build`. Si existe `public/hot` y no estás usando `npm run dev`, elimínalo: hace que se carguen assets de un servidor Vite inexistente. |
| Imágenes o logo que no cargan | Verificar `php artisan storage:link` y que `APP_URL` no fuerce un dominio distinto al que se usa para acceder. |
| Correo de recuperación no llega | Configuración SMTP y logs de correo; en local usar Mailpit. |
| Error de conexión MySQL | Credenciales, puerto y base creada con `utf8mb4_unicode_ci`. |

## 9. Pendientes de fases posteriores

- PWA instalable y offline limitado: Fase 07.
- Impresión térmica y KDS: Fase 04.
- Mesas y POS táctil: Fase 03.
- Catálogo, traducciones de productos y tasas de cambio: Fase 02.
- Caja, pagos y división de cuentas: Fase 05.
- SIFEN/e-Kuatia: Fase 08, solo con documentación oficial y validación profesional.
