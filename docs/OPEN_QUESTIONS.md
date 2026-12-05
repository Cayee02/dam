# Preguntas abiertas y decisiones pendientes

Estas preguntas no bloquean la Fase 01, pero deben resolverse antes de implementar la funcionalidad correspondiente. No se deben inventar reglas fiscales, de pagos o de redondeo.

## Pagos

1. ~~¿Los cobros con tarjeta se registran manualmente...?~~ **Resuelto:** de forma manual (sin integración con proveedor) por el momento; igual para PIX. Ver `docs/BUSINESS_RULES.md`.
2. ~~¿PIX se usará en Paraguay...?~~ **Resuelto:** registro manual, igual que tarjeta, sin proveedor por ahora.
3. ¿Las transferencias requieren número de comprobante obligatorio? ¿Quién confirma la acreditación?
4. ¿Se aceptará pago en efectivo en USD/BRL además de PYG? ¿Se devuelve vuelto en la misma moneda o convertido? *(Ya implementado: efectivo mixto en las tres monedas con vuelto por moneda.)*
5. ~~¿Se permite propina?~~ **Resuelto:** no se admiten propinas. Existe un cargo por servicio configurable (fijo o porcentaje) en `/admin/settings`, implementado en la versión 3.4.20.
6. ~~¿Se permiten descuentos?~~ **Resuelto:** sí, descuento manual por pedido (fijo o porcentaje) al cobrar, con motivo opcional, aplicable por cualquier usuario con permiso de cobro. No se puede aplicar ni quitar si el pedido ya tiene un pago confirmado. Implementado en la versión 3.4.20.
7. ~~¿Un pago puede anularse después de cerrar la mesa?~~ **Resuelto:** no, se mantiene como está (sólo reembolso mientras la mesa sigue abierta).

## Monedas y redondeo

1. ¿Cuál es la moneda base de esta instalación: PYG, USD o BRL?
2. ¿Quién actualiza las tasas de cambio y con qué fuente? ¿Se cargan manualmente cada día?
3. ¿Qué regla de redondeo se aplica a PYG (0 decimales), USD (2) y BRL (2)? ¿Redondeo half-up, half-even o truncado?
4. ¿Cómo se divide un artículo compartido entre ocupantes cuando el importe no es divisible exactamente?
5. ¿Se muestra el equivalente en moneda base en la precuenta o solo la moneda original?

## Impuestos y fiscalidad

1. ¿Los precios del catálogo incluyen IVA o se agrega al final?
2. ¿Qué tasas aplican: 10%, 5%, exentas? ¿Hay productos con tasas distintas?
3. ¿La precuenta debe mostrar desglose de impuestos o solo el total?
4. ¿La factura fiscal se emite siempre, solo a pedido o para empresas? ¿Se usa SIFEN/e-Kuatia?
5. ¿Quién es el responsable tributario y qué RUC/razón social se imprime?
6. ¿Se requiere numeración de documentos, timbrado y vigencia? Validar con contador y DNIT.

## Mesas y operación

1. ¿Cuántos salones/áreas y mesas existen? ¿Capacidad de cada una?
2. Si llegan más ocupantes que la capacidad, ¿se bloquea o se advierte?
3. ¿Se permite unir mesas? ¿Cómo se reparte la cuenta después?
4. ¿Se permite mover una mesa con pedido ya enviado a cocina? ¿Quién autoriza?
5. ~~¿Un mozo puede abrir mesa y otro cobrarla? ¿Se asigna propina/comisión por mozo?~~ **Resuelto:** sí se puede cobrar quien no abrió la mesa; no hay comisión por mozo en el sistema (el personal recibe un pago aparte, fuera del sistema).
6. ~~¿Se necesita reserva de mesas en el MVP?~~ **Resuelto:** no, no se reservan mesas por el momento.

## Cocina e impresión

1. ¿Qué estaciones existen: cocina, bar, postres, sushi, parrilla?
2. ¿Qué impresoras y tamaños de papel se usarán (58 mm, 80 mm)? ¿USB, red, Bluetooth?
3. ¿La impresión será por diálogo del navegador o se instalará un bridge local?
4. ¿Qué comanda debe imprimirse: solo cocina, también bar, o una copia para el mozo?
5. ¿Qué hacer si la impresora falla y cocina no ve la comanda? ¿Quién confirma la recepción?
6. ¿Se necesita reimpresión con marca COPIA/REIMPRESIÓN? ¿Quién puede reimprimir?

## Idiomas y contenido

1. ¿El coreano se usará para el personal, para clientes o ambos?
2. ¿Quién revisará las traducciones de productos y categorías? No traducir automáticamente sin revisión.
3. ¿La precuenta debe imprimir caracteres coreanos? Validar fuente y soporte de impresora.
4. ¿El nombre comercial y el logo se muestran en español, inglés, coreano o combinados?

## PWA y offline

1. ¿Qué tablets y navegadores se usarán? ¿Android/Chrome, iPad/Safari?
2. ¿Se necesita que el menú sea consultable sin conexión o solo borradores de pedido?
3. ¿Cómo se resolverá un conflicto si dos mozos editan la misma mesa sin conexión?
4. ¿Se permite instalar la PWA en tablets compartidas con sesión persistente? ¿Cómo se cierra sesión?

## SIFEN / e-Kuatia

1. Obtener manuales oficiales vigentes de DNIT antes de diseñar el adaptador.
2. Confirmar si el restaurante emitirá factura electrónica desde el MVP o en una fase posterior.
3. Definir certificado digital, ambiente de homologación, numeración y contingencia con un profesional tributario.
4. No implementar endpoints, XML, CDC ni firma sin documentación oficial y pruebas de homologación.

## Infraestructura y respaldo

1. ¿Hosting propio, VPS o hosting compartido compatible con Laravel? ¿Hay SSH y cron?
2. ¿Se usará MySQL local o un servicio administrado?
3. ¿Dónde se guardarán backups y con qué frecuencia? ¿Quién prueba la restauración?
4. ¿Se requiere correo transaccional para recuperación de contraseña? ¿Qué proveedor?
5. ¿Se usará HTTPS con certificado propio o Let's Encrypt?

## Decisiones ya tomadas

- Instalación individual, sin tenants ni `tenant_id`.
- Monolito modular Laravel.
- Roles fijos con enum y Gates en el MVP.
- Implementación directa sin prototipo separado.
- Español como idioma inicial, con ES/EN/KO disponibles.
- PYG, USD y BRL; dinero con DECIMAL y formato por escala de moneda.
- La precuenta no es documento fiscal.
- Pagos, cierres de caja y emisión fiscal requieren conexión.
