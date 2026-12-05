# Manual de uso — Leo Restaurant

Versión del producto: 2.8.2 · Fases 00 a 08 implementadas.

## 1. Bienvenida y alcance

Leo Restaurant es un sistema web para restaurantes que se instala en el dominio propio del negocio. Cada instalación tiene su base de datos, usuarios, archivos y configuración. No es un SaaS ni una plataforma multi-restaurante.

Está pensado para usarse en **tablets táctiles horizontales y verticales**, con adaptación a escritorio y móvil. Los botones son grandes (48–56 px), la información importante queda visible y los mensajes son breves.

Flujo cubierto por el sistema:

```text
Abrir mesa → Cargar productos → Enviar a cocina → Preparar → Precuenta → Cobrar → Cerrar
```

La facturación electrónica SIFEN **no está habilitada**: solo existe un adaptador aislado y deshabilitado hasta homologación. La precuenta es un documento comercial, no fiscal.

Para una guía de bolsillo, ver [`GUIA_RAPIDA.md`](GUIA_RAPIDA.md).

## 2. Primer acceso

### Crear el primer administrador

El sistema no trae contraseñas por defecto. Desde la consola del servidor:

```powershell
php artisan app:create-admin
```

El comando pide nombre, correo y contraseña (oculta). No guardes la contraseña en el repositorio.

### Ingresar

1. Abrir la URL de la instalación, por ejemplo `http://127.0.0.1:8000` o el dominio real.
2. En la pantalla de acceso aparece el nombre y logo configurados.
3. Escribir correo y contraseña.
4. Opcionalmente marcar **Recordarme**.
5. Si olvidaste la contraseña, usar **¿Olvidaste tu contraseña?**; el enlace llega por correo configurado.

Usuarios inactivos no pueden entrar. Si un administrador desactiva a un usuario, su sesión se cierra automáticamente.

### Configuración mínima del primer día

1. **Configuración:** nombre comercial, dirección, teléfono, RUC, logo, colores, idioma, moneda base y zona horaria.
2. **Métodos de pago:** revisar efectivo, tarjeta, PIX y transferencia.
3. **Salones y mesas:** crear áreas y mesas con su capacidad.
4. **Productos:** crear categorías y productos con foto y precio.
5. **Usuarios:** crear cuentas para mozos, cajero y cocina.

## 3. La interfaz: panel, dashboard y navegación

### Preloader

Al abrir el sistema aparece una pantalla breve con el logo, una olla con vapor y una barra de progreso. Se muestra **una vez por sesión del navegador**; se puede tocar para saltarlo. No bloquea la operación y se oculta automáticamente.

### Barra lateral

El sidebar es el menú principal. Incluye:

- **Inicio**: dashboard común para todos los roles.
- **Pedidos táctiles**: selección de mesas y POS.
- **Productos, Categorías, Adicionales, Grupos, Vista previa**: catálogo.
- **Cocina**: pantalla KDS.
- **Caja y Resumen de caja**: cobros y reporte de turno.
- **Reportes**: resumen diario y ventas.
- **Usuarios, Configuración, Auditoría**: administración.
- **Salones y mesas, Inventario, Estaciones, Métodos de pago, Tasas de cambio**: configuración operativa.

Los módulos que tu rol no puede usar no aparecen o se muestran deshabilitados. En tablet estrecha el sidebar se abre con el botón de menú.

### Dashboard

El inicio es **universal**: muestra información operativa sin datos de dinero ni ingresos:

- Mesas activas, sesiones abiertas, comandas pendientes y productos disponibles.
- Accesos rápidos grandes a los módulos habilitados para tu rol.
- Información del entorno: rol, idioma, zona horaria y fase del proyecto.

### Notificaciones

Los cambios exitosos aparecen como **toasts** en una esquina, sin interrumpir el trabajo táctil. En **Configuración → Notificaciones** se puede activarlos/desactivarlos, elegir la esquina y ajustar la duración. Los errores de formulario se muestran junto al campo.

### Idioma

El selector de idioma está en la barra superior (ES / EN / KO). La preferencia se guarda en la sesión. Si falta una traducción se usa el idioma base del restaurante.

### Manual dentro de la aplicación

En el menú de usuario, debajo de **Mi perfil**, está **Manual y guías**. También se puede abrir `/docs`. El visor permite buscar documentos, navegar por secciones, copiar bloques de código e imprimir el documento actual. Todas las guías del sistema están ahí, sin salir de la app.

## 4. Flujo completo de un servicio

| Paso | Responsable | Acción principal | Resultado |
|---|---|---|---|
| 1 | Mozo | Abre mesa e indica ocupantes | Sesión `open`, pedido `open` |
| 2 | Mozo | Agrega productos, adicionales y observaciones | Líneas `draft` con hora |
| 3 | Mozo | Enviar a cocina | Comanda incremental por estación |
| 4 | Cocina | Preparando → Listo → Entregado | KDS actualizado |
| 5 | Mozo/Cajero | Solicitar precuenta | Documento comercial imprimible |
| 6 | Cajero | Registrar uno o varios pagos | Saldo conciliado |
| 7 | Mozo/Cajero | Cerrar mesa | Sesión `closed`, mesa libre |

Los artículos enviados a cocina **no se borran**: se cancelan o devuelven con motivo.

## 5. Roles y permisos

| Rol | Puede hacer |
|---|---|
| **Administrador** | Todo: configuración, usuarios, catálogo, mesas, POS, cocina, caja, reportes, auditoría, devoluciones. |
| **Gerente** | Supervisar operación, ver cocina, caja, reportes y auditoría; autorizar devoluciones. No gestiona usuarios. |
| **Cajero** | Caja, cobros, precuentas, devoluciones autorizadas, resumen de caja, POS y vista de cocina. |
| **Mozo** | Abrir mesas, cargar pedidos, enviar a cocina, consultar estados y solicitar precuenta. |
| **Cocina** | Ver KDS y cambiar estados de preparación. |

La autorización se valida siempre en servidor. Ocultar un botón no sustituye al permiso.

## 6. Configuración inicial

En **Configuración** se agrupan:

- **Identidad:** nombre comercial, frase, razón social, RUC y dirección.
- **Contacto:** teléfono, correo, ciudad y país.
- **Marca:** logo principal y colores primario, secundario y acento. Los cambios se reflejan en panel, login, PWA y botones.
- **Localización:** idioma predeterminado, moneda base (PYG/USD/BRL) y zona horaria.
- **Inventario:** activación global del control de stock.
- **Notificaciones:** posición, duración y activación de toasts.

En **Métodos de pago** se activan los medios y se define si requieren referencia. En **Tasas de cambio** se cargan tasas manuales por par de monedas; cada pago guarda la tasa aplicada.

En **Impresión de ventas** se configura el ticket térmico: papel de 80 o 58 mm, copias, tamaño de letra, intensidad, bloques a incluir y mensajes del pie. La vista previa muestra el resultado antes de guardar y los cambios se aplican al comprobante de pago. La impresión automática abre el diálogo del navegador; la impresión silenciosa necesitaría un agente local no incluido. El QR fiscal de SIFEN permanece deshabilitado hasta homologación DNIT.

En **Impresoras y colas** se registran las impresoras de caja y cocina con su IP y puerto (la recomendada es Laimonton RP331A, 80 mm). Al enviar una comanda o cobrar, se crea un trabajo de impresión. Si la impresora falla, el pedido o el pago **no se pierden**: el trabajo queda marcado como fallido y se puede reintentar desde la cola; la cocina ve el estado en cada comanda. El comando `php artisan app:process-print-queue` reintenta los pendientes.

## 7. Guía del Administrador y Gerente

### Usuarios

Crear usuarios con **Usuarios → Nuevo usuario**. Definir nombre, correo, rol y estado. Se puede editar rol, desactivar cuentas y restablecer contraseñas. No se puede desactivar el propio usuario ni dejar la instalación sin administrador activo.

### Auditoría

**Auditoría** muestra accesos, cambios de configuración, usuarios, cancelaciones, devoluciones, pagos y cierres de caja. Cada registro incluye actor, fecha y motivo cuando aplica.

### Estaciones de cocina

**Estaciones** permite crear Cocina, Bar, Postres u otras. Cada estación tiene código, orden, papel 58/80 mm e impresión opcional.

### Salones y mesas

**Salones y mesas** define áreas, mesas, capacidad y disponibilidad. Una mesa fuera de servicio no aparece en el POS.

### Cambiar colores

1. Ir a **Configuración**.
2. Elegir colores en **Marca** y guardar.
3. Recargar si el navegador mantiene caché.
4. Verificar que los botones y el sidebar usen la nueva paleta.

Si los colores no se aplican, revisar la sección de solución de problemas.

## 8. Guía del Mozo / POS táctil

### Abrir una mesa

1. Entrar a **Pedidos táctiles**.
2. Ver el resumen de mesas libres, ocupadas y con cuenta solicitada.
3. Tocar una mesa libre y pulsar **Abrir mesa**.
4. Ajustar el número de ocupantes con **− / +**.
5. Si supera la capacidad, marcar la confirmación.
6. Pulsar **Abrir**.

Se crea una sesión y un pedido vacío. La hora de apertura queda registrada.

### Cargar productos

En tablet, una barra fija muestra la mesa, los ocupantes, la cantidad de artículos, el último producto agregado y el total aunque estés viendo el catálogo. Tocarla abre el ticket completo.

1. En la pantalla del pedido, elegir una categoría o buscar por nombre.
2. Tocar la tarjeta del producto:
   - Si no tiene adicionales, se agrega con un toque.
   - Si tiene opciones, se abre una hoja con grupos, cantidades y observaciones rápidas.
3. Seleccionar adicionales, cantidad y observación.
4. Pulsar **Agregar**.

Aparece una notificación lateral confirmando el producto agregado. Si la tarjeta no tiene adicionales, se agrega con un toque y el aviso aparece de inmediato, sin esperar al servidor.

El ticket de la izquierda muestra cada línea compacta con hora, cantidad, adicionales, observación y estado **Pendiente**. El total se actualiza solo.

### Enviar a cocina

Pulsar **Enviar a cocina**. El servidor crea una comanda por estación con solo las líneas nuevas y la envía automáticamente a la impresora de cocina configurada. Si la impresora falla, la comanda sigue guardada y visible en el KDS, y aparece un aviso para revisar la cola de impresión. Las líneas pasan a **Enviado** y ya no se pueden editar desde el ticket. Agregar otro plato genera una comanda nueva sin duplicar las anteriores.

### Imprimir precuenta

En el pie del ticket hay un botón **Imprimir precuenta**. Lo puede usar el mozo o cualquier usuario con acceso al POS: genera un comprobante comercial con el detalle y el total de la mesa para llevárselo al cliente. No es un documento fiscal.

Si ya se generó una precuenta en esta sesión, en **Acciones** aparece **Reimprimir precuenta**, marcada como copia. Cada generación y reimpresión queda auditada.

### Cancelar una línea pendiente

En una línea **Pendiente** se pueden usar los botones **Observación** y **Adicionales** para cambiarla antes de enviarla: se abren los grupos de adicionales, las notas rápidas y un campo libre. Solo se puede editar mientras esté pendiente.

Para cancelar, tocar **Cancelar artículo** y confirmar el diálogo corto: ya no hace falta escribir un motivo (se registra uno por defecto). La línea desaparece del ticket activo pero queda en el historial. Si ya había sido enviada, se envía también un aviso de cancelación a la impresora de cocina y el stock se devuelve.

### Trasladar o unir mesas

En la pantalla del pedido, abrir **Acciones** al pie del ticket:

- **Trasladar**: elegir una mesa libre de destino y confirmar.
- **Unir**: elegir otra sesión activa; sus artículos se mueven a la mesa destino y los ocupantes se suman.

Ese panel también contiene el aviso sobre comandas y los botones de borradores, para no ocupar espacio en la vista principal.

Ambas acciones quedan auditadas.

### Cobro rápido desde el POS

En el ticket, el botón **Cobrar** abre un modal de cobro rápido sin salir de la mesa. Solo pueden usarlo los roles con permiso de cobro (**Administrador, Gerente y Cajero**); el mozo no lo ve.

El modal muestra el saldo pendiente, los métodos de pago y, para efectivo, los tres campos por moneda (Gs., US$ y R$). Al registrar el pago, el ticket y el saldo se actualizan al instante y aparece **Imprimir comprobante**, que abre el comprobante de pago en otra pestaña.

El comprobante es un recibo comercial no fiscal. La emisión de factura fiscal y la impresión automática quedan pendientes de configuración y homologación; no se activa SIFEN sin validación profesional.

### Precuenta y borradores

- **Solicitar cuenta** cambia el estado de la mesa a “Cuenta solicitada”.
- En **Acciones**, **Guardar borrador local** almacena el ticket en el dispositivo. Está marcado como **NO enviado a cocina** y no se sincroniza automáticamente: evita duplicados, pero debe reingresarse manualmente si se necesita en el servidor.
- **Borrar borradores** limpia los datos locales de esa tablet.

## 9. Guía del Cajero

### Abrir y cerrar turno

1. Entrar a **Caja**.
2. Pulsar **Abrir turno** e indicar el fondo inicial por moneda (PYG/USD/BRL).
3. Al finalizar, pulsar **Cerrar turno** e ingresar el contado por moneda.
4. El sistema muestra la diferencia entre esperado y contado.

No se puede cobrar sin un turno abierto.

### Cobrar una cuenta

1. Entrar a **Caja → Pedidos para cobrar** y elegir la mesa.
2. Revisar total, pagado y saldo.
3. Opcionalmente imprimir la **precuenta** (no fiscal).
4. Tocar un método de pago. Para tarjeta, transferencia u otros, el formulario muestra importe, moneda y referencia si aplica.
5. Para **efectivo**, el formulario muestra tres campos simultáneos —**Gs., US$ y R$**— con el saldo equivalente en cada moneda. Ingresar el efectivo recibido directamente en el campo de la moneda que entrega el cliente; no hay que seleccionar la moneda primero.
6. Pulsar **Registrar pago**. El importe se aplica al saldo en orden Gs., USD y BRL, y el vuelto se calcula en la moneda de cada entrega.

Se pueden agregar varios pagos con distintos métodos y monedas. El saldo se recalcula con la tasa guardada en cada pago. Un pago duplicado por reintento no se registra dos veces.

### Dividir la cuenta

En el checkout, abrir **Dividir cuenta** y elegir:

- **Por ocupante:** asignar artículos a comensales; los compartidos se reparten con decimales.
- **Por producto:** indicar qué comensal consume cada producto.
- **Importe manual:** escribir el importe de cada comensal; la suma debe igualar el total.

Los pagos se pueden asignar a un comensal cuando la división está activa.

### Devoluciones

Si un plato servido se devuelve:

1. En la sección **Cancelaciones y devoluciones** del checkout, tocar **Devolver y reembolsar**.
2. Escribir el motivo y confirmar.
3. El reembolso se vincula al pago original y nunca lo supera.
4. El estado del pago pasa a reembolsado parcial o total.

### Comprobante

Cada pago tiene un comprobante interno imprimible desde el icono de impresora en el historial de pagos. No es un documento fiscal.

## 10. Guía de Cocina

1. Entrar a **Cocina**.
2. Filtrar por estación si hay varias.
3. Las comandas nuevas aparecen en **Pendiente** con badge **NUEVA**.
4. Tocar **Empezar** → pasa a **Preparando**.
5. Tocar **Listo** → pasa a **Listo**.
6. Tocar **Entregar** al servir.

Cada comanda muestra mesa, ocupantes, hora, artículos, adicionales y observaciones.

### Impresión

- El botón **Imprimir** abre el diálogo del navegador con una vista térmica de 58/80 mm.
- **Reimprimir** genera una copia marcada como **COPIA / REIMPRESIÓN** y queda auditada.
- Si la impresora falla, usar **Falló impresión**: la comanda sigue en KDS y no se pierde el pedido.
- **Ya imprimí** confirma manualmente la impresión.

No se promete impresión silenciosa universal.

## 11. Catálogo, precios e inventario

- **Categorías** con orden y visibilidad.
- **Productos** con foto, nombre, descripción, precio, moneda, disponibilidad y orden.
- Campos opcionales: costo, cantidad en stock, unidad y control de inventario.
- **Adicionales** agrupados con mínimo y máximo de selección y ajuste de precio.
- **Vista previa** muestra el menú visual con fotos y precios; no permite pedidos.
- **Inventario** registra entradas y salidas. El stock negativo se permite y se registra; no bloquea la venta.

Los productos se pueden traducir al español, inglés y coreano. Si falta traducción se usa el idioma base.

### Menú DAM importado

El catálogo de producción viene del PDF `DAM MENU NOVO(A).pdf`: 13 categorías y 74 platos con precios en guaraníes. Las fotos se extrajeron del propio PDF y se guardan en `storage/app/public/products/dam/`.

Para volver a cargarlo o actualizarlo:

```powershell
php artisan app:import-dam-menu --replace
```

El comando es idempotente; `--replace` desactiva los productos que no pertenecen al menú DAM. Los datos editables están en `database/data/dam-menu.php`. Ver [`DAM_MENU_IMPORT.md`](DAM_MENU_IMPORT.md) antes de cambiar precios o fotos: algunas fotos de páginas de collage son representativas y requieren revisión visual.

## 12. Cancelaciones y devoluciones

- Antes del cobro: cancelar la línea con motivo. No se borra físicamente.
- Después del cobro: devolver el plato y registrar reembolso vinculado al pago.
- Ninguna devolución supera el importe original.
- Con inventario activo, la cancelación o devolución repone el stock.
- Todo queda en `order_events` y en la auditoría general.

## 13. Reportes

- **Resumen diario:** bruto, devoluciones, neto, pagos y pedidos pagados.
- **Ventas:** filtros por fecha, producto, método de pago y usuario; totales por cada dimensión, barras de participación y equivalente en las tres monedas.
- **Resumen de caja:** fondo, contado, diferencia y neto por turno y moneda.
- **Consumos por mesa y cliente:** listado diario con una fila por pedido, numerado por mesa y día (Mesa 1 · Cliente 1, Mesa 1 · Cliente 2, etc.). La misma mesa puede repetirse y los totales nunca se agrupan ni se suman entre monedas. Cada fila abre el detalle con mozo, artículos, pagos y saldo; se exporta a **XLSX** (consumos, detalle y pagos) o **PDF A4**, y se imprime en **A4** o **rollo térmico de 80 mm**.
- **Exportar:** desde **Ventas detalladas** se descarga el informe en **XLSX** (cuatro hojas: resumen, productos, métodos y usuarios) o en **PDF** (informe listo para imprimir). También está **Imprimir** desde navegador.
- El PDF usa fuentes Helvetica/WinAnsi: es correcto para español e inglés; el texto coreano puede no representarse. El XLSX conserva UTF-8 sin problema.

Administrador y Gerente ven todos los reportes; Cajero solo el resumen de caja.

## 14. PWA e instalación en tablets

1. Abrir la URL en Chrome (Android) o Safari (iPad).
2. Usar **Agregar a pantalla de inicio** o **Instalar aplicación**.
3. Confirmar que el icono y el nombre son los del restaurante.
4. La app se abre en modo standalone.

El service worker guarda solo recursos estáticos. Si no hay conexión aparece una página offline. Los pagos, cierres de caja y envíos a cocina requieren conexión.

## 15. Seguridad y buenas prácticas

- Usar HTTPS en producción.
- No compartir contraseñas ni dejarlas en el repositorio.
- Cerrar sesión en tablets compartidas.
- No guardar tarjetas, CVV ni secretos en el sistema.
- Revisar auditoría periódicamente.
- Respaldar base de datos y `storage/app/`.
- No habilitar facturación fiscal sin homologación DNIT y validación profesional.

## 16. Solución de problemas

| Síntoma | Causa probable y solución |
|---|---|
| Colores de `/settings` no se aplican | Si existe `public/hot`, elimínalo cuando no uses `npm run dev`. Ejecuta `npm run build` y recarga. |
| Botones primarios azules | Orden CSS incorrecto; ya corregido importando Bootstrap dentro de `app.css`. Recompila con `npm run build`. |
| Logo o fotos no cargan | Ejecuta `php artisan storage:link`. Las imágenes usan rutas relativas `/storage/...`, no dependen de `APP_URL`. |
| Preloader no desaparece al navegar | Ya corregido en navegaciones `wire:navigate`. Si persiste, recarga y limpia `sessionStorage` del navegador. |
| No se puede cerrar una mesa | El pedido tiene saldo pendiente. Cobra o anula antes de cerrar. |
| No aparecen toasts | Revisa **Configuración → Notificaciones**: pueden estar desactivados o con duración muy corta. |
| No se puede cobrar | Abre un turno de caja primero. |
| Error de impresión | Revisa la vista de impresión; el pedido sigue en KDS. Puedes reimprimir. |
| Correo de recuperación no llega | Revisa la configuración SMTP y los logs. En local se puede usar Mailpit. |
| Estilos rotos tras actualizar | `npm run build` y `php artisan optimize:clear`. |

Si el problema continúa, revisar `storage/logs/laravel.log`.

## 17. Glosario

- **Sesión de mesa:** tiempo en que la mesa está ocupada, con número de ocupantes.
- **Pedido:** conjunto de líneas de una sesión.
- **Línea:** producto agregado con snapshot de nombre, precio, moneda, adicionales y hora.
- **Comanda:** envío incremental a una estación de cocina.
- **KDS:** pantalla visual de cocina.
- **Precuenta:** documento comercial imprimible; no es factura.
- **Pago:** registro de cobro con método, moneda, tasa y referencia.
- **Devolución:** reversión de un plato con motivo y reembolso.
- **Borrador local:** ticket guardado en el dispositivo, no enviado al servidor.
- **White label:** personalización de nombre, logo y colores por instalación.

## 18. Lanzamiento y verificación

Antes de poner la instalación en producción:

1. Ejecutar `php artisan app:preflight`.
2. Revisar [`CHECKLIST_PRODUCCION.md`](CHECKLIST_PRODUCCION.md).
3. Completar [`PRUEBAS_REALES.md`](PRUEBAS_REALES.md) con tablet, impresoras y piloto.
4. No habilitar facturación fiscal sin homologación DNIT y validación profesional.

La fase de lanzamiento se considera cerrada solo cuando no queden pruebas reales pendientes ni fallos críticos, y el restaurante apruebe el piloto. Hasta entonces el estado es **software listo, pendiente de validación real**.

## 19. Recursos adicionales

- [`GUIA_RAPIDA.md`](GUIA_RAPIDA.md) — pasos esenciales.
- [`INSTALLATION.md`](INSTALLATION.md) — instalación y despliegue.
- [`ORDER_WORKFLOW.md`](ORDER_WORKFLOW.md) — flujo de pedidos.
- [`DINING_POS.md`](DINING_POS.md) — mesas y POS.
- [`KITCHEN_WORKFLOW.md`](KITCHEN_WORKFLOW.md) y [`PRINTING_SYSTEM.md`](PRINTING_SYSTEM.md) — cocina e impresión.
- [`PAYMENT_SYSTEM.md`](PAYMENT_SYSTEM.md) — pagos y caja.
- [`REFUNDS.md`](REFUNDS.md) — cancelaciones y devoluciones.
- [`PWA.md`](PWA.md) — instalación y offline.
- [`SIFEN_INTEGRATION.md`](SIFEN_INTEGRATION.md) y [`FISCAL_ADAPTER.md`](FISCAL_ADAPTER.md) — fiscalidad.
- [`DAM_MENU_IMPORT.md`](DAM_MENU_IMPORT.md) — menú DAM importado, fotos y advertencias.
- [`REQUIREMENTS.md`](REQUIREMENTS.md) y [`BUSINESS_RULES.md`](BUSINESS_RULES.md) — reglas del producto.
- [`CHECKLIST_PRODUCCION.md`](CHECKLIST_PRODUCCION.md) y [`PRUEBAS_REALES.md`](PRUEBAS_REALES.md) — lanzamiento.
