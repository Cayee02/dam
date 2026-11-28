# Fase 15 — Analítica digital

## Objetivo
Mostrar al restaurante qué pasó en el portal digital usando únicamente eventos que el sistema registró realmente. No inferir visitas desde páginas vistas ni inventar importes cobrados.

## Estado
**Implementada y probada.** Siguiente: Fase 16 (seguridad, pruebas móviles y documentación final).

## Eventos registrados

Tabla `digital_events` con `type`, mesa, QR, visitante, pedido, solicitud y `occurred_at`:

| Evento | Cuándo se registra |
|---|---|
| `qr_scan` | Primera visita de un visitante al abrir el portal con un QR válido (misma condición que el contador de escaneos). |
| `digital_order` | Al enviar un pedido digital nuevo. Los reintentos idempotentes no generan otro evento. |
| `digital_order_confirmed` | Cuando el personal confirma un pedido pendiente en el POS. |
| `service_request` | Al crear una solicitud de mozo, cuenta o asistencia. Las solicitudes duplicadas se rechazan antes de registrar. |

Los eventos de pedido y confirmación se escriben dentro de la transacción correspondiente: si falla la operación, no queda un evento huérfano.

## Reporte

- Ruta `/reports/digital`, protegida por `view-reports` (Administrador y Gerente).
- Filtro por rango de fechas con valores por defecto desde inicio de mes hasta hoy.
- KPI: visitas por QR, pedidos digitales, confirmados, solicitudes, tiempo medio de atención y conversión pedidos/visitas.
- Tablas: actividad por día, actividad por mesa, solicitudes por tipo y pedidos por estado (estos dos últimos se derivan de `service_requests` y `orders`, registros reales).
- Estado vacío, botón de impresión y acceso desde el menú Reportes y el dashboard.

## No incluido a propósito

- Visualizaciones de páginas del menú, del PDF ni de la cuenta: no se registran como eventos.
- Ingresos cobrados: los pedidos digitales no crean pagos; la caja y los pagos tienen sus propios reportes.
- Identidad personal del visitante: se guarda el identificador anónimo de sesión, sin datos personales.

## Traducciones y pruebas

- Textos ES/EN/KO en `digital_analytics.php`.
- 6 pruebas: evento único por visita, registro de pedido y confirmación, idempotencia, solicitudes, agregación del resumen y permisos del reporte.

## Verificación

```
php artisan test                  # 230 pruebas, 802 aserciones, 0 fallos
php vendor/bin/pint --test
npm run build
php artisan app:preflight
```
