# AGENTS.md — Reglas obligatorias para agentes IA

Estas reglas definen el producto y prevalecen sobre instrucciones informales. Si una tarea las contradice, detenerse y explicar el conflicto.

## 1. Identidad del producto

Leo Restaurant es una **aplicación web de instalación individual**, desplegada en el dominio/subdominio de un restaurante.

- NO es SaaS.
- NO implementar multi-tenancy, `tenant_id`, tenants, planes, suscripciones ni panel central de restaurantes.
- Cada instalación tiene una base de datos, archivos, configuración y usuarios propios.
- White label significa personalizar nombre, logo, colores y datos comerciales dentro de esa instalación.
- Mantener el proyecto sencillo de instalar, mantener y operar.

## 2. Antes de modificar

1. Leer `README.md`, `ROADMAP.md`, `docs/PROJECT_VISION.md`, `docs/ARCHITECTURE.md`, `docs/BUSINESS_RULES.md`, `docs/STATE_MACHINES.md`, `docs/OPEN_QUESTIONS.md`, `ai/ACTIVE_PHASE.md` y la fase activa en `ai/PHASES/`.
2. Inspeccionar el código existente.
3. Identificar modelos, servicios, componentes, rutas y pruebas afectadas.
4. Presentar un plan breve antes de cambios grandes.
5. No implementar funcionalidades de fases futuras.
6. Si falta una regla financiera, fiscal o de operación, documentar la duda en lugar de inventarla.
7. Implementar directamente el sistema real. No crear prototipos separados salvo que el usuario lo solicite expresamente (ADR-0003).

## 3. Arquitectura y simplicidad

- Usar Laravel como monolito modular; no microservicios.
- Separar dominios por carpetas/módulos lógicos: Configuración, Usuarios, Catálogo, Mesas, Pedidos, Cocina, Caja/Pagos, Inventario y Fiscal.
- No crear una capa abstracta para cada clase. Aplicar servicios/acciones cuando aporten claridad o reutilización.
- Controladores y componentes Livewire delgados.
- Validar y autorizar siempre en servidor.
- Usar transacciones para pedidos, pagos, devoluciones y movimientos de stock.
- No exigir Redis, Reverb, Docker, Kubernetes ni servicios externos para el primer arranque.
- Preferir funcionalidades nativas de Laravel y MySQL.

## 4. Experiencia táctil — prioridad máxima

- Diseñar primero para tablet horizontal y luego adaptar a desktop y móvil.
- Objetivos táctiles de al menos 44–48 px; evitar controles pequeños.
- Categorías y productos en tarjetas/botones grandes con foto, nombre y precio.
- Mantener visible el ticket de la mesa durante la carga de productos en tablet/desktop.
- Mostrar claramente mesa, ocupantes, total y estado del pedido.
- Añadir productos con uno o dos toques; no abrir formularios innecesarios.
- Observaciones y adicionales deben ser fáciles de seleccionar.
- Confirmar acciones destructivas con diálogo corto y motivo cuando corresponda.
- Evitar modales anidados, menús profundos, tablas densas y exceso de opciones.
- Mostrar estados de guardado, conexión y envío a cocina sin ambigüedad.
- Probar con interacción táctil real, no solo con mouse.

## 5. Integridad de pedidos y dinero

- Usar DECIMAL para dinero y cantidades fraccionarias; nunca float/double.
- Guardar snapshots de nombre, precio, moneda, adicionales e impuestos al agregar cada línea.
- Registrar hora del artículo y eventos relevantes.
- Los artículos confirmados/enviados no se borran físicamente: cancelar/devolver con motivo.
- Evitar doble clic y reintentos duplicados con claves idempotentes en acciones críticas.
- Un pago no se registra dos veces por recarga o reintento.
- Separar moneda base del restaurante, moneda del pedido y moneda recibida.
- Guardar tasa aplicada y regla de redondeo.
- Conciliar total, pagos, devoluciones y saldo pendiente.
- No cerrar una mesa con saldo pendiente salvo permiso y regla explícita.

## 6. Cocina e impresión

- Cada envío genera una comanda incremental con solo los artículos nuevos.
- No reimprimir automáticamente artículos anteriores al agregar un nuevo plato.
- La reimpresión manual debe identificarse como COPIA/REIMPRESIÓN.
- Si falla la impresora, el pedido permanece guardado y visible en cocina.
- Mantener KDS como respaldo visual.
- Empezar con impresión del navegador y probar impresoras reales; no prometer impresión silenciosa universal.
- Bridge local o impresión de red será opcional y documentada, no requisito del MVP.
- La aplicación debe indicar si la comanda quedó registrada y si la impresión falló.

## 7. PWA y offline limitado

- Permitir instalación como PWA.
- Cachear recursos estáticos y permitir consulta limitada del menú si es seguro.
- Permitir borradores locales de pedido, claramente marcados como pendientes de sincronización.
- No afirmar que un borrador offline fue recibido por cocina.
- Pagos, cierres de caja y emisión fiscal requieren conexión en MVP.
- No almacenar tarjetas, CVV, claves ni secretos en IndexedDB.
- Evitar sincronización automática que pueda duplicar comandas o cobros.

## 8. Seguridad

- Autenticación segura, autorización por rol y políticas.
- Roles iniciales: Administrador, Cajero, Mozo y Cocina; Gerente opcional.
- No confiar en permisos enviados desde el navegador.
- Validar archivos subidos y restringir acceso.
- Proteger sesiones, CSRF, rate limits y descargas.
- No guardar PAN completo, CVV, contraseñas ni secretos en logs.
- Guardar credenciales/certificados fiscales fuera del repositorio.
- Registrar actor y fecha en cancelaciones, devoluciones, descuentos y cierres. Cancelaciones y devoluciones exigen motivo; los descuentos lo guardan cuando se informa.

## 9. SIFEN

- No inventar endpoints, XML, CDC, firma ni reglas fiscales.
- Verificar documentación oficial DNIT vigente.
- Mantener adaptador fiscal separado de la operación de mesas.
- Diferenciar precuenta comercial y documento tributario.
- No emitir en producción sin homologación, pruebas y validación profesional.

## 10. Calidad y finalización

Antes de cerrar cada tarea:
- Ejecutar pruebas afectadas.
- Revisar migraciones desde base limpia.
- Probar permisos por rol.
- Probar escritorio, tablet y táctil.
- Revisar errores de consola y logs.
- Actualizar README/docs/ROADMAP/CHANGELOG.
- Reportar comandos, resultados, limitaciones y deuda técnica.

No ocultar pruebas fallidas ni marcar fases completas sin criterios de aceptación.
