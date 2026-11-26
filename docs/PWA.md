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

La PWA no está implementada en la Fase 01. El layout ya incluye meta tags de viewport, `theme-color` y colores dynamic branding; el manifest, el service worker y el comportamiento offline se implementan en la Fase 07.
