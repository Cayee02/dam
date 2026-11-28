# Pruebas reales pendientes — Leo Restaurant

Este registro separa lo ya verificado por software de lo que requiere hardware, dominio real y personal del restaurante. No se marcará como completado sin evidencia.

## Ya verificado en desarrollo

- Pruebas automatizadas: `php artisan test`.
- Estilo y formato: `php vendor/bin/pint --test`.
- Build de assets: `npm run build`.
- Migraciones desde base limpia.
- Flujos: mesas, pedidos, cocina, pagos, devoluciones, inventario, reportes y PWA.
- Verificación previa: `php artisan app:preflight`.

## Pendiente de hardware y entorno real

| Prueba | Entorno | Responsable | Resultado | Evidencia |
|---|---|---|---|---|
| Abrir mesa y cargar plato en tablet horizontal | Restaurante | Mozo | Pendiente | |
| Cambiar a tablet vertical sin perder ticket | Restaurante | Mozo | Pendiente | |
| Agregar adicionales y observación con guantes/táctil | Restaurante | Mozo | Pendiente | |
| Enviar comanda incremental y verificar que no se duplica | Restaurante | Mozo/Cocina | Pendiente | |
| Imprimir en impresora térmica 58 mm | Restaurante | Cocina | Pendiente | |
| Imprimir en impresora térmica 80 mm | Restaurante | Caja | Pendiente | |
| Simular fallo de impresora y confirmar KDS | Restaurante | Cocina | Pendiente | |
| Cobro mixto con efectivo y tarjeta real | Restaurante | Cajero | Pendiente | |
| Pago en USD/BRL con tasa configurada | Restaurante | Cajero | Pendiente | |
| División por ocupantes en mesa real | Restaurante | Cajero | Pendiente | |
| Precuenta impresa con caracteres coreanos | Restaurante | Caja | Pendiente | |
| PWA instalada en Android/Chrome | Tablet real | TI | Pendiente | |
| PWA instalada en iPad/Safari | Tablet real | TI | Pendiente | |
| Navegación sin conexión y página offline | Tablet real | TI | Pendiente | |
| Borrador local identificado como no enviado | Tablet real | Mozo | Pendiente | |
| HTTPS y certificado en dominio real | Servidor | TI | Pendiente | |
| Backup y restauración en servidor real | Servidor | TI | Pendiente | |
| Roles: verificar que cada usuario solo vea lo suyo | Restaurante | Administrador | Pendiente | |
| Piloto con servicio completo | Restaurante | Equipo | Pendiente | |
| Escanear QR impreso en mesa real y ver bienvenida | Restaurante | Mozo/Cliente | Pendiente | |
| Pedir desde el portal y confirmar en POS (modalidad configurada) | Restaurante | Cliente/Mozo | Pendiente | |
| Ver mi consumo con totales en PYG/USD/BRL | Restaurante | Cliente | Pendiente | |
| Abrir menú PDF y navegar páginas en el navegador del tablet | Tablet real | Cliente/TI | Pendiente | |
| PWA del portal instalada en Android/Chrome | Tablet real | TI | Pendiente | |
| PWA del portal instalada en iPad/Safari | Tablet real | TI | Pendiente | |
| Solicitar mozo/cuenta/asistencia y ver campana en POS | Restaurante | Cliente/Mozo | Pendiente | |
| Revisar `/reports/digital` con datos del piloto | Restaurante | Administrador | Pendiente | |

## Cómo registrar un resultado

Para cada fila:

1. Fecha de la prueba.
2. Dispositivo y navegador.
3. Pasos ejecutados.
4. Resultado: **OK**, **OK con observación** o **Fallo**.
5. Captura o descripción de evidencia.
6. Acción correctiva si aplica.

## Criterio para dar por cerrada la Fase 09

- Todas las filas de hardware y dominio real tienen resultado.
- No hay fallos críticos abiertos.
- El restaurante aprueba el piloto.
- El checklist de producción está completo.

Mientras tanto, la documentación puede decir: **“Implementación de software completada; pendiente de validación en hardware y piloto”**.

La Fase 16 dejó listas las verificaciones automáticas de seguridad y preparación móvil (`docs/TESTING_STRATEGY.md`), pero esas pruebas comprueban marcado y reglas del servidor: no acreditan las filas de hardware, instalación de PWA ni piloto de esta tabla.
