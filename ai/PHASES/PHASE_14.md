# Fase 14 — PWA del cliente, branding y personalización

## Objetivo
Que el cliente pueda instalar el portal como PWA de forma opcional, y que el restaurante personalice la experiencia (mensaje de bienvenida, portada, servicios habilitados, modalidad de pedidos y firma de Leo Systems) desde una pantalla de configuración.

## Estado
**Implementada y probada.** Siguiente: Fase 15 (analítica digital).

## Implementado
- [x] Manifiesto propio por mesa en `/mesa/{token}/manifest.webmanifest` (`portal.manifest`), con `start_url` y `scope` del portal, colores del restaurante e iconos 192/512.
- [x] El layout `layouts.portal` usa el manifiesto por token en lugar del manifiesto fijo del personal.
- [x] Botón discreto **Instalar menú** que sólo aparece si el navegador dispara `beforeinstallprompt`; la instalación nunca es obligatoria ni automática.
- [x] Service worker específico del portal (`public/sw-portal.js`): guarda recursos estáticos y la página de respaldo; jamás cachea pedidos, pagos ni datos del cliente. Las acciones que cambian dinero siguen requiriendo conexión.
- [x] Pantalla `/settings/smart-dining` con interruptores grandes para `portal_enabled`, `digital_orders_enabled`, `waiter_requests_enabled`, `bill_requests_enabled` y `brand_enabled`.
- [x] Selector de modalidad: **Confirmación por personal** (por defecto) o **Envío directo a cocina**.
- [x] Mensaje de bienvenida y subida de imagen de portada (`covers/`, JPG/PNG/WebP, máximo 2 MB), con opción de quitarla.
- [x] `RestaurantProfile::coverUrl()` y portada aplicada a la bienvenida del portal con degradado del color del restaurante.
- [x] Firma **Powered by Leo Systems** enlazada a `https://leo-systems-py.com`, configurable con `brand_enabled` sin reemplazar nombre, logo ni colores del restaurante.
- [x] Si `portal_enabled` es falso, las rutas del portal devuelven 404 y los QR dejan de abrirlo.
- [x] Auditoría de cambios de configuración y de eliminación de portada, con validación y autorización en servidor (`manage-settings`).
- [x] Traducciones ES/EN/KO y 8 pruebas nuevas de manifiesto, permisos, configuración, portada, firma y portal desactivado.

## Vista de consumo (pedido del cliente)
Además, desde `/mesa/{token}` se agregó el botón **Ver mi consumo** que abre `/mesa/{token}/cuenta`:
- Lista de artículos del pedido activo con cantidad, adicionales, observación y hora.
- Total en la moneda base y equivalentes en PYG, USD y BRL usando las tasas guardadas.
- Aviso explícito: es un resumen comercial, no factura, precuenta fiscal ni comprobante de pago.

## Menú en PDF (agregado en esta fase)

- `public/menus/menu.pdf` contiene el menú original del restaurante y se despliega con el proyecto.
- Botones **Ver menú PDF** en la bienvenida y en el menú digital; el visor del navegador aporta paginación y zoom.
- `/settings` permite reemplazar el PDF (sólo PDF, hasta 100 MB) con auditoría; la ruta y el límite están en `config/restaurant.php`.
- Guía operativa: `docs/MENU_PDF.md`.

## Límites
- La PWA es opcional; sin service worker la aplicación sigue funcionando.
- No se promete impresión silenciosa ni pagos/facturación offline.
- No se agregaron Reverb, Pusher ni servicios externos.
- La analítica digital queda para la Fase 15.

## Verificación
```
php artisan test                  # 217 pruebas, 756 aserciones, 0 fallos
php vendor/bin/pint --test
npm run build
php artisan app:preflight
```
