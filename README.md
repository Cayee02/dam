# Leo Restaurant

**Sistema web de gestión para restaurantes, con POS táctil, pedidos, cocina, caja y facturación.**
Producto instalable de Leo Systems.

- Versión: 3.4.11 (Fases 00 a 08 completadas; Fase 09 con software listo y validación real pendiente; Fases 10 a 16 de Smart Dining con software y pruebas automáticas listos; impresión bilingüe ES/KO, parámetros compartidos y tickets de cuentas saldadas; pendiente de tablet, impresoras, dominio y piloto)
- Enfoque: aplicación web de instalación individual
- Despliegue: dominio o subdominio propio del restaurante
- Idiomas de interfaz: español, inglés y coreano
- Monedas base: PYG (Gs), USD ($), BRL (R$)
- Estado: sistema completo con manual integrado, checklist de producción y verificación automática; pendiente de tablet/impresoras reales y piloto

## 1. Qué estamos construyendo

Leo Restaurant es un sistema práctico para administrar la operación diaria de un restaurante de cocina coreana/asiática, o de cualquier negocio que configure su propia marca. Se instala una vez en un servidor/hosting y se accede mediante su dominio, por ejemplo `restaurante.com.py`.

**No es un SaaS ni una plataforma multi-tenant.** Cada instalación corresponde a un restaurante o negocio, tiene su propia base de datos, usuarios, configuración y archivos. No se construirá un panel central para administrar restaurantes clientes, planes, suscripciones ni tenants.

El sistema debe ser fácil de aprender, rápido y especialmente cómodo en pantallas táctiles. La prioridad es operar mesas y pedidos con pocos toques.

## 2. Perfiles de uso

- **Administrador:** configura el restaurante, usuarios, productos, mesas, métodos de pago y reportes.
- **Cajero:** administra caja, precuentas, cobros, pagos mixtos, devoluciones autorizadas y cierres.
- **Mozo:** abre mesas, registra ocupantes, agrega productos, observaciones y adicionales, y consulta el estado.
- **Cocina:** recibe comandas y actualiza preparación desde una pantalla dedicada.
- **Gerente (opcional):** consulta reportes y auditoría; puede autorizar acciones según permisos.

Los permisos son simples. No se construye un sistema de roles excesivamente granular en el MVP.

## 3. Funciones principales

1. Panel administrativo con sidebar responsive y estados claros.
2. Autenticación segura, recuperación de contraseña y usuario inactivo sin acceso.
3. White label: nombre, logo, colores, datos comerciales, idioma, moneda base y zona horaria.
4. Usuarios con roles fijos: Administrador, Gerente, Cajero, Mozo y Cocina.
5. Auditoría de accesos, cambios de configuración y cambios de usuarios.
6. Interfaz ES/EN/KO con selector de idioma por sesión.
7. Monedas PYG/USD/BRL con formato decimal seguro (sin float).
8. Catálogo con categorías, productos con foto, traducciones ES/EN/KO, adicionales y stock opcional.
9. Tasas de cambio configurables y conversor; precios por producto en su moneda.
10. Métodos de pago gestionables: efectivo, tarjeta, PIX, transferencia y otros.
11. Vista previa del catálogo con tarjetas grandes, nombre y precio.
12. Salones, mesas, capacidad, ocupantes y estados libre/ocupada/cuenta solicitada.
13. POS táctil de dos paneles: ticket a la izquierda y catálogo a la derecha, con adicionales y observaciones.
14. Apertura, traslado y unión de mesas con auditoría y una sola sesión activa por mesa.
15. Comandas incrementales por estación con KDS y colas Pendiente/Preparando/Listo.
16. Impresión térmica desde navegador con reimpresión marcada como COPIA y fallback visual en KDS.
17. Turnos de caja con arqueo por moneda y pagos con idempotencia.
18. Precuenta comercial no fiscal y comprobante interno de pago.
19. Pagos mixtos, multimoneda, vuelto y división de cuentas por comensal.
20. Cancelaciones y devoluciones con motivo, historial y reembolso vinculado al pago.
21. Inventario opcional por producto con movimientos y reposición automática.
22. PWA instalable con manifest, iconos, service worker y página offline.
23. Borradores locales marcados como no enviados a cocina.
24. Dashboard universal con accesos rápidos táctiles y notificaciones laterales configurables.
25. Reportes conciliados de ventas, consumos diarios por mesa y cliente, caja, productos, métodos de pago y usuarios.
26. Adaptador fiscal aislado y deshabilitado hasta homologación DNIT y validación profesional.
27. Visor de documentación interactivo dentro de la app, accesible desde el menú de usuario.
28. Checklist de producción, comando `app:preflight` y registro de pruebas reales.
29. Catálogo real importado desde `DAM MENU NOVO(A).pdf`: 13 categorías, 74 platos con precios en PYG, traducciones y 62 fotos, mediante `php artisan app:import-dam-menu`.
30. Arquitectura preparada para piloto y lanzamiento.

## 4. Stack

- Backend: PHP 8.3+ y Laravel 13.
- Interfaz: Livewire 4 + Volt.
- Estilos: Bootstrap 5 + tokens propios con CSS variables.
- Base de datos: MySQL 8/InnoDB.
- Impresión: navegador/KDS en fases posteriores.
- Pruebas: PHPUnit.
- Assets: Vite.

Usar un **monolito modular sencillo**. No introducir microservicios, Kubernetes, Redis obligatorio ni infraestructura compleja para el MVP.

## 5. Estado del proyecto

### Completado

- **Fase 00 — Definición funcional y base:** flujos, estados, roles, reglas y decisiones documentadas. Implementación directa sin prototipo separado (ADR-0003).
- **Fase 01 — Instalación, configuración y usuarios:**
  - Laravel 13 instalado en la raíz del proyecto.
  - MySQL como base de desarrollo (`leo_restaurant_v2`).
  - Perfil único del restaurante con logo, colores, idioma, moneda y zona horaria.
  - Autenticación, recuperación de contraseña, cierre de sesión y bloqueo de usuarios inactivos.
  - Roles con enum y Gates de Laravel.
  - Panel con sidebar responsive y páginas de Inicio, Configuración, Usuarios, Auditoría y Mi perfil.
  - Auditoría de acciones sensibles.
  - Traducciones ES/EN/KO de la interfaz.
  - 33 pruebas automatizadas en verde.
- **Fase 02 — Catálogo, idiomas, monedas y métodos de pago:**
  - Categorías con orden, visibilidad y traducciones.
  - Productos con foto, precio por moneda, descripción, adicionales, costo y stock opcional.
  - Grupos de adicionales con mínimo/máximo y opciones con ajuste de precio.
  - Traducción ES/EN/KO de catálogo con fallback al idioma base.
  - Tasas de cambio por par de monedas, conversión inversa y probador de conversión.
  - Métodos de pago seedados y gestionables.
  - Vista previa visual del catálogo.
  - 59 pruebas automatizadas en verde.
- **Fase 03 — Mesas y POS táctil:**
  - Salones y mesas con capacidad, orden y disponibilidad.
  - Sesiones de mesa con ocupantes y estado libre/ocupada/cuenta solicitada.
  - Apertura, traslado y unión de mesas con transacciones y auditoría.
  - Pedidos y líneas con snapshot de producto, precio, moneda y adicionales, registrados por hora.
  - POS de dos paneles con ticket persistente, categorías, búsqueda, adicionales y observaciones rápidas.
  - Adaptación a tablet horizontal y vertical con pestañas Ticket/Productos.
  - 79 pruebas automatizadas en verde.
- **Fase 04 — Pedidos y cocina:**
  - Estaciones configurables (Cocina, Bar, Postres) con impresión opcional y papel 58/80 mm.
  - Envío incremental: solo artículos nuevos, una comanda por estación y numeración consecutiva.
  - KDS con columnas Pendiente/Preparando/Listo, filtro por estación y badge de comandas nuevas.
  - Impresión térmica desde el navegador, reimpresión marcada como COPIA y registro de fallos sin perder el pedido.
  - Botón "Enviar a cocina" habilitado en el POS; estados de línea sincronizados con KDS.
  - 95 pruebas automatizadas en verde.
- **Fase 05 — Caja y pagos:**
  - Turnos de caja con fondo inicial y arqueo por PYG/USD/BRL.
  - Precuenta imprimible no fiscal y comprobante interno de pago.
  - Pagos mixtos y parciales con método configurable, moneda recibida, tasa aplicada y vuelto.
  - Idempotencia para evitar cobros duplicados por reintento.
  - División por ocupante, producto o importe manual con saldo por comensal.
  - 113 pruebas automatizadas en verde.
- **Fase 06 — Cancelaciones, devoluciones e inventario:**
  - Cancelación de artículos con motivo, usuario e historial en el pedido.
  - Devolución de platos servidos con reembolso vinculado al pago original.
  - Límites de reembolso y estados de pago `partially_refunded` / `refunded`.
  - Inventario opcional por producto con movimientos auditados y reposición en devoluciones.
  - 131 pruebas automatizadas en verde.
- **Fase 07 — PWA y offline limitado:**
  - Manifest dinámico con branding del restaurante e iconos 192/512.
  - Service worker con caché solo de recursos estáticos y página offline.
  - Indicador online/offline y borradores locales marcados como NO enviados a cocina.
  - Dashboard universal sin datos financieros y accesos rápidos grandes para touch.
  - Notificaciones tipo noty, laterales y configurables desde Configuración.
  - 137 pruebas automatizadas en verde.
- **Fase 08 — Reportes y módulo fiscal:**
  - Resumen diario, ventas por producto/método/usuario y resumen de caja.
  - Exportación CSV e impresión desde navegador.
  - Adaptador fiscal aislado y deshabilitado: sin XML, CDC ni emisión sin homologación.
  - 149 pruebas automatizadas en verde.

### En curso / siguientes fases

- Fase 09: pruebas reales, instalación y lanzamiento.

El detalle está en `ROADMAP.md` y `ai/PHASES/`.

## 6. Instalación rápida (local)

Requisitos: PHP 8.3+, Composer, MySQL 8, Node 20+.

```powershell
composer install
copy .env.example .env
php artisan key:generate
# Crear base de datos vacía y configurar DB_* en .env
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan app:create-admin
# Opcional solo en desarrollo: datos de ejemplo coreanos
php artisan db:seed --class=DemoCatalogSeeder
php artisan db:seed --class=DemoDiningSeeder
php artisan serve
```

Guía completa: `docs/INSTALLATION.md`. Los datos de ejemplo no se cargan en producción.

> No existen credenciales por defecto en el código. En este entorno de desarrollo se creó el usuario `admin@leorestaurant.local` con contraseña temporal `Admin2026!Korea`. Cámbiala desde **Mi perfil** o vuelve a crear el administrador en producción.

## 7. Principios de producto

- La pantalla de pedidos será táctil: botones grandes, alto contraste, texto legible y pocas acciones.
- El POS mostrará el ticket de la mesa a la izquierda y el catálogo a la derecha en escritorio/tablet horizontal.
- Cada artículo agregado mostrará hora, cantidad, observación, adicionales y estado.
- Los artículos enviados a cocina no se eliminan: se cancelan o devuelven con motivo.
- Los precios, impuestos, moneda y nombre del producto se guardan como snapshot al registrar la línea.
- Los importes usan DECIMAL, nunca float.
- Una precuenta no es una factura ni un documento fiscal.
- Las funciones opcionales permanecen ocultas o desactivadas si el restaurante no las utiliza.

## 8. Seguridad

- Autenticación nativa de Laravel, hash de contraseñas, CSRF, rate limit de login y recuperación.
- Autorización por roles en servidor mediante Gates; la interfaz nunca sustituye la validación.
- Usuarios inactivos se desconectan automáticamente.
- Auditoría de accesos, configuración y usuarios sin registrar contraseñas ni secretos.
- Subida de logo validada por MIME real y tamaño máximo.
- HTTPS, backups y credenciales fiscales fuera del repositorio en producción.

## 9. SIFEN

La integración fiscal debe investigarse con documentación oficial vigente de DNIT y validación de un profesional tributario. No inventar XML, CDC, firma, endpoints, numeración ni estados. Mantener el módulo fiscal desacoplado de pedidos y caja. No habilitar producción sin homologación y pruebas. Fuentes iniciales en `docs/SIFEN_SOURCES.md`.

## 10. Manual de uso

- **Dentro de la app:** menú de usuario → **Manual y guías**, o abrir `/docs`.
- Visor interactivo con búsqueda, índice por sección, copia de código e impresión.
- [`docs/MANUAL.md`](docs/MANUAL.md) — manual completo por rol y por módulo.
- [`docs/GUIA_RAPIDA.md`](docs/GUIA_RAPIDA.md) — pasos esenciales en una página.
- [`docs/DAM_MENU_IMPORT.md`](docs/DAM_MENU_IMPORT.md) — importación del menú DAM, fotos y advertencias.
- [`docs/CHECKLIST_PRODUCCION.md`](docs/CHECKLIST_PRODUCCION.md) y [`docs/PRUEBAS_REALES.md`](docs/PRUEBAS_REALES.md) — cierre del proyecto.

## 11. Cómo trabajar con IA

1. Leer `AGENTS.md`, `README.md`, `ROADMAP.md` y la documentación indicada en AGENTS.
2. Confirmar la fase activa en `ai/PHASES/` y `ai/ACTIVE_PHASE.md`.
3. Inspeccionar el código antes de modificarlo.
4. Implementar solo la tarea aprobada, sin prototipos paralelos.
5. Ejecutar pruebas y revisar logs.
6. Verificar desktop, tablet y pantalla táctil.
7. Actualizar documentación y roadmap.
8. No agregar complejidad ni dependencias sin justificar su valor para el restaurante.

Código y marca pertenecen a Leo Systems, sujetos a licencias de dependencias de terceros.
