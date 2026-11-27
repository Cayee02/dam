# Guía rápida — Leo Restaurant

Para el manual completo, ver [`MANUAL.md`](MANUAL.md).

## 1. Entrar al sistema

1. Abrir la URL del restaurante o `http://127.0.0.1:8000`.
2. Ingresar correo y contraseña entregados por el administrador.
3. Si aparece la pantalla de cocina, tocarla para omitirla.
4. Cambiar idioma arriba: **ES / EN / KO** si lo necesitas.
5. Para ver el manual dentro de la app: menú de usuario → **Manual y guías**.

## 2. Configurar lo mínimo el primer día

Solo Administrador:

1. **Configuración:** nombre comercial, logo, colores, moneda base e idioma.
2. **Métodos de pago:** confirmar que efectivo, tarjeta, PIX y transferencia estén activos.
3. **Salones y mesas:** crear áreas y mesas con capacidad.
4. **Productos:** crear categorías y productos con foto y precio.
5. **Usuarios:** crear mozo, cajero y cocina.

## 3. Atender una mesa en 5 pasos

Mozo:

1. **Pedidos táctiles →** elegir mesa libre.
2. Ajustar ocupantes con **− / +** y tocar **Abrir**.
3. Tocar categoría o buscar producto; tocar la tarjeta para agregarlo.
4. Si pide adicionales, elegirlos y tocar **Agregar**.
5. Tocar **Enviar a cocina**.

El ticket queda a la izquierda con hora y estado de cada plato.

## 4. Cobrar una cuenta en 5 pasos

Cajero:

1. **Caja →** si no hay turno, tocar **Abrir turno** e ingresar fondo por moneda.
2. **Pedidos para cobrar →** elegir la mesa.
3. Opcional: **Imprimir precuenta**.
4. Tocar el método de pago, ingresar importe y referencia si aplica. Para efectivo, ingresar lo recibido y ver el vuelto.
5. **Registrar pago**. Repetir con otro medio si el cliente paga mixto.

Cuando el saldo llega a cero, tocar **Cerrar mesa** desde el POS o la mesa correspondiente.

## 5. Cocina en 3 pasos

1. **Cocina →** ver comandas nuevas en **Pendiente**.
2. Tocar **Empezar**, luego **Listo** y luego **Entregar**.
3. Para imprimir, tocar **Imprimir**. Si falla, tocar **Falló impresión**: el pedido no se pierde.

## 6. Cambiar idioma

Arriba a la derecha, tocar el icono de idioma y elegir **ES**, **EN** o **KO**.

## 7. Instalar en una tablet

1. Abrir la URL en Chrome o Safari.
2. Menú del navegador → **Agregar a pantalla de inicio** o **Instalar aplicación**.
3. Abrir el icono instalado: Se inicia en modo pantalla completa.

Sin conexión aparece una página de aviso. Los pagos y envíos a cocina requieren conexión.

## 8. Si algo falla

| Problema | Acción rápida |
|---|---|
| Colores o estilos raros | Ejecuta `npm run build`; si existe `public/hot`, elimínalo. |
| No carga el logo | Ejecuta `php artisan storage:link`. |
| Preloader no desaparece | Recarga la página y vuelve a entrar. |
| No se puede cobrar | Abre un turno de caja. |
| No se puede cerrar mesa | Falta saldo por cobrar. |
| No suena/imprime | Usa el KDS; revisa la impresora y reimprime. |

Para más detalles, ver el capítulo **Solución de problemas** del manual.
