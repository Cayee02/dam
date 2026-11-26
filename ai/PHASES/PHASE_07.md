# Fase 07 — PWA y offline limitado (completada)

## Objetivo
Permitir instalar Leo Restaurant en tablets y ofrecer un comportamiento offline claro, sin duplicar comandas ni cobros.

## Tareas
- [x] Manifest dinámico con nombre comercial, colores e iconos 192/512.
- [x] Iconos PWA generados desde la marca por defecto (`scripts/generate-pwa-icons.php`).
- [x] Service worker con caché de recursos estáticos (`/build`, `/icons`, favicon).
- [x] Página offline para navegaciones sin conexión.
- [x] Indicador online/offline en layouts de administración y POS.
- [x] Borradores locales en IndexedDB, guardados manualmente desde el ticket del POS.
- [x] Borradores marcados como “NO enviados a cocina”; sin sincronización automática.
- [x] Dashboard universal sin información financiera y accesos rápidos táctiles.
- [x] Notificaciones tipo noty, laterales y configurables (posición/duración/activación).

## Criterios de aceptación
- [x] PWA instalable con manifest y service worker.
- [x] No se cachean páginas privadas ni datos sensibles.
- [x] Los borradores offline nunca se confunden con pedidos confirmados.
- [x] No hay sincronización automática que duplique comandas o pagos.
- [x] 137 pruebas automatizadas, 399 aserciones, 0 fallos.

## Resultado
- Controlador `ManifestController`; rutas `/manifest.webmanifest`.
- Archivos públicos: `sw.js`, `offline.html`, `icons/icon-192.png`, `icons/icon-512.png`.
- Componente `toast-stack` y ajustes de notificaciones en `restaurant_profiles`.
- Dashboard reescrito como panel operativo universal.

## No incluido en esta fase
- Reportes, SIFEN, impresión silenciosa ni bridge local.

Siguiente fase: `PHASE_08.md`.
