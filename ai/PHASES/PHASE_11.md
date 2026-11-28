# Fase 11 — Portal público del cliente y menú digital

## Objetivo
Permitir que el cliente, al escanear el QR de su mesa, abra un portal público sin cuenta ni app, reconozca la mesa y consulte el menú real del restaurante.

## Estado
**Implementada y probada.** Siguiente: Fase 12 (carrito y pedidos digitales).

## Implementado
- [x] Rutas públicas con throttle: `/mesa/{token}` y `/mesa/{token}/menu`.
- [x] Validación del QR activo y de mesa válida; token inválido o revocado devuelve 404.
- [x] `customer_sessions`: visitante anónimo con token propio, idioma y última actividad. El escaneo se contabiliza una vez por visitante.
- [x] Layout `layouts.portal` móvil-first con meta PWA, colores del restaurante y firma **Powered by Leo Systems** con enlace oficial.
- [x] Pantalla de bienvenida con logo, nombre comercial, mesa, selector ES/EN/KO y acceso al menú.
- [x] Menú digital con categorías, búsqueda y tarjetas de producto (foto, nombre, descripción, precio, adicionales).
- [x] Reutilización de `products`, `categories`, `modifierGroups` y `translations`; no se creó un segundo catálogo.
- [x] Traducciones ES/EN/KO en `portal.php` y `smart_dining.php`.
- [x] Estilos `.lr-portal-*` con objetivos táctiles grandes y diseño mobile-first.
- [x] Pruebas de QR válido/inválido, menú, traducciones y contador de escaneos.

## Deliberadamente diferido
- Botones de **Solicitar mozo** y **Solicitar cuenta** visibles pero deshabilitados (Fase 13).
- Carrito funcional y envío de pedidos (Fase 12).
- PWA instalable del cliente y prompt de instalación (Fase 14).
- Configuración editable del portal y de la firma Leo Systems (Fase 14).

## Riesgos
- El QR fiscal SIFEN y el QR de PIX no se tocan: este QR es de acceso a mesa, no de pago ni facturación.
- El menú es solo lectura: no se pueden enviar pedidos ni modificar importes desde aquí todavía.
