# Fase 00 — Definición funcional y base del proyecto

## Objetivo
Acordar el flujo más simple y dejar documentadas las decisiones críticas antes de implementar módulos completos. **No se construye un prototipo separado**: se implementa directamente el sistema real (ADR-0003).

## Tareas
- [x] Leer README, AGENTS, arquitectura y reglas de negocio.
- [x] Confirmar instalación individual en dominio propio; eliminar referencias a SaaS/multi-tenant.
- [x] Dibujar flujo Mozo → Pedido → Cocina → Precuenta → Caja.
- [x] Documentar wireframe POS: ticket izquierdo, catálogo derecho (`design/SCREEN_LAYOUTS.md`).
- [x] Definir adaptación tablet vertical y móvil (`docs/UI_UX_GUIDELINES.md`).
- [x] Definir roles y permisos mínimos (`docs/ROLES_PERMISSIONS.md`, ADR-0004).
- [x] Definir estados de pedido, línea, comanda, pago y mesa (`docs/STATE_MACHINES.md`).
- [x] Revisar entidades y relaciones sin `tenant_id` (`docs/DATABASE_SCHEMA.md`, `docs/DATABASE_RELATIONSHIPS.md`).
- [x] Definir requisitos de impresión según hardware disponible (`docs/PRINTING_SYSTEM.md`).
- [x] Documentar preguntas abiertas de pagos, moneda, impuestos y SIFEN (`docs/OPEN_QUESTIONS.md`).
- [x] Registrar decisión de implementación directa sin prototipo (ADR-0003).
- [x] Corregir referencias heredadas a tenants en documentación y plantillas de tareas.

## Criterios de aceptación
- Flujos, wireframes y layouts documentados y revisables.
- Se entiende cómo abrir mesa, agregar producto, enviar cocina y cobrar.
- Ninguna decisión de arquitectura SaaS permanece.
- La documentación de decisiones está actualizada.
- La validación táctil formal se realizará sobre el POS real en la Fase 03, no sobre un prototipo.

## Salida
Decisiones críticas documentadas y proyecto Laravel real iniciado en la Fase 01.
