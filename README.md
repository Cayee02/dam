# Leo Restaurant

**Sistema web de gestión para restaurantes, con POS táctil, pedidos, cocina, caja y facturación.**  
Producto instalable de Leo Systems.

- Versión documental: 2.0.0
- Enfoque: aplicación web de instalación individual
- Despliegue: dominio o subdominio propio del restaurante
- Idiomas: español, inglés y coreano
- Monedas: PYG (Gs), USD ($), BRL (R$)

## 1. Qué estamos construyendo

Leo Restaurant es un sistema práctico para administrar la operación diaria de un restaurante. Se instala una vez en un servidor/hosting y se accede mediante su propio dominio, por ejemplo `restaurante.com.py`.

**No es un SaaS ni una plataforma multi-tenant.** Cada instalación corresponde a un restaurante o negocio, tiene su propia base de datos, usuarios, configuración y archivos. No se construirá un panel central para administrar restaurantes clientes, planes, suscripciones ni tenants.

El sistema debe ser fácil de aprender, rápido y especialmente cómodo en pantallas táctiles. La prioridad es operar mesas y pedidos con pocos toques.

## 2. Perfiles de uso

- **Administrador:** configura el restaurante, usuarios, productos, mesas, métodos de pago y reportes.
- **Cajero:** administra caja, precuentas, cobros, pagos mixtos, devoluciones autorizadas y cierres.
- **Mozo:** abre mesas, registra ocupantes, agrega productos, observaciones y adicionales, y consulta el estado.
- **Cocina:** recibe comandas y actualiza preparación desde una pantalla dedicada.
- **Gerente (opcional):** consulta reportes y autoriza acciones según permisos.

Los permisos deben ser simples y comprensibles. No crear un sistema de roles excesivamente granular en el MVP.

## 3. Funciones principales

1. Panel administrativo con sidebar sencillo y responsive.
2. POS táctil: mesas, ocupantes, categorías, productos y ticket de la mesa.
3. Catálogo con fotos, precios, descripciones, adicionales y observaciones.
4. Stock, cantidad y costo opcionales por producto.
5. Comandas incrementales a cocina al enviar nuevos artículos.
6. Vista KDS de cocina y opción de impresión según estación.
7. Precuenta imprimible en caja; claramente identificada como no fiscal.
8. Pagos configurables: efectivo, tarjeta, PIX, transferencia y otros.
9. Pagos combinados, pagos parciales y división de cuenta por ocupante o producto.
10. Devoluciones/cancelaciones con motivo y permisos.
11. Mesas y capacidad configurables; abrir, trasladar y unir mesas.
12. Idiomas ES/EN/KO y monedas PYG/USD/BRL.
13. Personalización de nombre, logo, colores y datos del restaurante.
14. PWA instalable; modo offline limitado a consulta y borradores.
15. Integración SIFEN/e-Kuatia como módulo fiscal posterior y validado.

## 4. Stack propuesto

- Backend: PHP + Laravel 13.
- Interfaz: Livewire 4 + Volt.
- Estilos: Bootstrap 5 y componentes propios.
- Base de datos: MySQL 8/InnoDB.
- PWA: Web App Manifest, Service Worker e IndexedDB.
- Tiempo real: polling eficiente o broadcasting si el despliegue lo permite; no hacer Redis/Reverb obligatorios para iniciar.
- Pruebas: Pest o PHPUnit.
- Impresión: impresión del navegador como primera opción; impresión de red/bridge local como mejora opcional después de validar hardware real.

Usar un **monolito modular sencillo**. No introducir microservicios, Kubernetes, Redis obligatorio ni infraestructura compleja para el MVP.

## 5. Principios de producto

- La pantalla de pedidos debe ser táctil: botones grandes, alto contraste, texto legible y pocas acciones.
- La pantalla POS debe mostrar el ticket de la mesa a la izquierda y el catálogo a la derecha en escritorio/tablet horizontal; en pantallas estrechas usar pestañas o paneles apilados.
- Cada artículo agregado debe mostrar hora, cantidad, observación, adicionales y estado.
- Los artículos enviados a cocina no se eliminan: se cancelan/devolucionan con motivo.
- Los pedidos se guardan en el servidor; la interfaz debe confirmar claramente cuándo se guardó y cuándo se envió a cocina.
- Los precios, impuestos, moneda y nombre del producto se guardan como snapshot al registrar la línea.
- Los importes usan DECIMAL, nunca float.
- Una precuenta no es una factura ni un documento fiscal.
- Las funciones opcionales deben permanecer ocultas o desactivadas si el restaurante no las utiliza.

## 6. Instalación y dominio

El producto debe poder desplegarse en un hosting compatible con Laravel o VPS:

1. Crear base de datos propia para esa instalación.
2. Configurar `.env`, dominio, HTTPS, zona horaria y correo.
3. Ejecutar migraciones y seeders iniciales.
4. Crear el primer usuario administrador mediante instalador seguro o comando Artisan.
5. Configurar almacenamiento, backups y cron/queue si se usan.
6. Acceder desde navegador e instalar como PWA en tablets compatibles.

No incluir datos de clientes de otros restaurantes ni compartir base de datos entre instalaciones.

## 7. Alcance del MVP

Prioridad de desarrollo:
1. Configuración inicial, usuarios y permisos simples.
2. Productos, categorías, idiomas y monedas.
3. Salones, mesas y ocupantes.
4. POS táctil y pedidos.
5. Comandas/cocina e impresión.
6. Precuenta, caja, pagos mixtos y división.
7. Cancelaciones y devoluciones.
8. PWA instalable y offline limitado.
9. Reportes básicos.
10. SIFEN/e-Kuatia después de investigar y validar los requisitos oficiales.

Fuera del MVP: delivery de terceros, marketplace, multi-tenant, suscripciones SaaS, contabilidad completa, CRM avanzado, compras complejas y automatizaciones de marketing.

## 8. SIFEN

La integración fiscal debe investigarse con documentación oficial vigente de DNIT y validación de un profesional tributario. No inventar XML, CDC, firma, endpoints, numeración ni estados. Mantener el módulo fiscal desacoplado de pedidos y caja. No habilitar producción sin homologación y pruebas.

## 9. Cómo trabajar con IA

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md` y `docs/PROJECT_VISION.md`.
2. Leer la fase activa en `ai/PHASES/`.
3. Inspeccionar el código antes de modificarlo.
4. Implementar solo la tarea aprobada.
5. Probar en desktop, tablet y pantalla táctil.
6. Actualizar documentación y roadmap.
7. No agregar complejidad ni dependencias sin justificar su valor para el restaurante.

Código y marca pertenecen a Leo Systems, sujetos a licencias de dependencias de terceros.
