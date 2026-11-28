# Fase 13 — Solicitudes de atención y panel del personal

## Objetivo
Que el cliente pueda pedir mozo, cuenta o asistencia desde el QR y que el personal lo vea y lo gestione de inmediato.

## Estado
**Implementada y probada.** Siguiente: Fase 14 (PWA del cliente, branding y personalización).

## Implementado
- [x] Tabla `service_requests` con tipo, estado, mensaje, actor que atiende y tiempos.
- [x] Enums `ServiceRequestType` (waiter/bill/assistance) y `ServiceRequestStatus` (pending/attended/finished).
- [x] Botones funcionales en el portal: **Solicitar mozo**, **Solicitar cuenta** y **Consulta o asistencia**.
- [x] Control de repetición: máximo una solicitud pendiente por tipo y mesa, y coeficiente de 1 minuto por visitante.
- [x] Panel `/attention` con tarjetas por mesa, tiempo transcurrido, estado y acciones **Atender** / **Finalizar**, con polling de 10 s.
- [x] Badge de solicitudes pendientes en la barra superior y acceso desde el dashboard.
- [x] Indicador de solicitud pendiente en las tarjetas de mesa del POS, con polling de 15 s.
- [x] Auditoría de creación, atención y finalización.
- [x] Traducciones ES/EN/KO y pruebas de creación, duplicados, ciclo de atención y permisos.

## Notificaciones
Se usa la infraestructura existente: toast de Livewire al confirmar la solicitud y polling en el panel del personal. No se agregó Reverb, Pusher ni dependencias de tiempo real.

## Integración con estados de mesa
No se reemplazó `DiningTable::status()`. Se agregó un indicador complementario de solicitud pendiente sobre la tarjeta de mesa existente, para mantener compatibilidad con el flujo actual.
