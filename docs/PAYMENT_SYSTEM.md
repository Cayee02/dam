# Caja y pagos

## Métodos configurables
El administrador puede activar, desactivar y ordenar métodos como efectivo, tarjeta, PIX, transferencia bancaria y otros. PIX puede no aplicar a todos los restaurantes.

## Pagos mixtos
Un pedido puede pagarse con varios métodos. Ejemplo: parte en efectivo y parte con tarjeta. Cada registro conserva importe, moneda recibida, tasa aplicada, referencia opcional, cajero y fecha.

## División
Permitir:
- Por ocupante/comensal.
- Por productos seleccionados.
- Por importe manual.
- División equitativa.

Mostrar siempre total, pagado y saldo.

## Monedas
Definir moneda base de la instalación (PYG, USD o BRL) y tasas configurables. Guardar moneda original y conversión usada. No usar tasas actuales para recalcular históricos.

## Caja
Apertura, movimientos, pagos, devoluciones y cierre por turno. Arqueo y diferencias registrados.

## Integridad
No duplicar pagos por doble clic/reintento. Los pagos se guardan en transacción. La precuenta es documento comercial no fiscal.

## Implementado en Fase 05

- Los cobros se registran solo dentro de un turno de caja abierto.
- Cada pago conserva moneda recibida, tasa aplicada, importe convertido a la moneda del pedido, referencia, cajero y fecha.
- Se admiten efectivo, tarjeta, PIX, transferencia y otros desde los métodos configurados; la transferencia requiere referencia.
- El vuelto se calcula en la moneda recibida; el importe base usa DECIMAL y redondeo `HalfUp`.
- Una clave de idempotencia única evita duplicar pagos por doble clic o reintento.
- El pedido se bloquea durante el cobro: un pago que supera el saldo se rechaza.
- La división puede ser por ocupante, por producto o por importe manual; los sobrantes se reparten con decimales.
- Los reembolsos y devoluciones se implementan en la Fase 06.
