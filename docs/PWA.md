# PWA y modo offline limitado

## Objetivo

Instalar Leo Restaurant en tablets desde el navegador y ofrecer una experiencia similar a una aplicación.

## MVP
- Web App Manifest con nombre, iconos, colores y `display: standalone`.
- Service Worker para cachear recursos estáticos y shell de aplicación.
- Indicador visible online/offline.
- No cachear páginas privadas sensibles de forma indiscriminada.
- Borradores locales opcionales en IndexedDB, marcados como no enviados.
- Sincronización manual/controlada al recuperar conexión, con identificadores únicos.

## Restricciones offline
No permitir en MVP:
- Cobrar o confirmar pagos.
- Cerrar caja.
- Emitir documento fiscal.
- Confirmar envío de comanda a cocina.

Un pedido creado offline debe indicar claramente “BORRADOR LOCAL — NO RECIBIDO POR EL SERVIDOR”.

## Seguridad y conflictos
No almacenar tarjetas, CVV, tokens sensibles ni certificados. Validar en servidor al sincronizar. Nunca reemplazar silenciosamente pedidos confirmados. Probar reconexión, duplicados y cierre de sesión.

## Instalación
Documentar instalación en Android/Chrome y navegadores compatibles de iPad. La disponibilidad de impresión y capacidades PWA depende del navegador y dispositivo.

## Estado

## Implementado en Fase 07

- `GET /manifest.webmanifest` genera el manifest con nombre, colores e iconos del restaurante.
- Iconos PNG 192/512 en `public/icons`, generables con `php scripts/generate-pwa-icons.php`.
- `public/sw.js` cachea solo recursos estáticos (`/build`, `/icons`, favicon) y sirve `offline.html` si falla una navegación.
- No se cachean páginas privadas, pagos, caja ni datos del pedido.
- Indicador online/offline en administración y POS.
- Borradores locales en IndexedDB, guardados manualmente desde el ticket del POS.
- Los borradores se muestran como “BORRADOR LOCAL — NO RECIBIDO POR EL SERVIDOR”.
- No hay sincronización automática: evita duplicar comandas o cobros al reconectar.

## Instalación en tablets

1. Abrir la URL HTTPS de la instalación en Chrome (Android) o Safari (iPad).
2. Usar “Agregar a pantalla de inicio” / “Instalar aplicación”.
3. Verificar que aparece el icono y que se abre en modo standalone.
4. Probar una navegación sin conexión: debe mostrar la página offline, nunca un pedido falso.
