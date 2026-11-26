# Requisitos funcionales y no funcionales

## Producto

Sistema web de instalación individual para restaurante, publicado en dominio propio. No SaaS, no multi-tenant.

## Funcionales

### Configuración
- Nombre comercial, logo, colores y datos del restaurante.
- Idioma predeterminado y selección ES/EN/KO.
- Moneda base y tasas de cambio.
- Zona horaria.
- Configuración de mesas, áreas, estaciones de cocina e impresoras.

### Usuarios
- Administrador, Cajero, Mozo y Cocina; Gerente opcional.
- Activar/desactivar usuarios.
- Permisos claros para descuentos, anulaciones, devoluciones y cierres.

### Catálogo
- Categorías y productos con fotos.
- Nombre, descripción, precio y disponibilidad.
- Traducciones de interfaz y catálogo.
- Adicionales configurables, grupos y selección obligatoria/opcional.
- Observación libre por producto.
- Stock, cantidad, costo y unidad opcionales.

### Mesas y pedidos
- Crear áreas y cantidad de mesas libremente.
- Definir capacidad de mesa.
- Registrar ocupantes al abrir mesa.
- Abrir, mover, unir y liberar mesas.
- Agregar productos rápidamente.
- Registrar fecha/hora por artículo.
- Enviar nuevos artículos a cocina de forma incremental.

### Cocina
- Vista por estación.
- Estados pendiente, preparando y listo.
- Comandas impresas o visualizadas en KDS.
- Reimpresión explícita y registrada.

### Caja
- Precuenta imprimible no fiscal.
- Métodos de pago configurables: efectivo, tarjeta, PIX, transferencia y otros.
- Pagos parciales y mixtos.
- División por comensal, producto o importe.
- Registro de moneda recibida y tasa aplicada.

### Devoluciones
- Cancelar líneas con motivo.
- Devolver productos/platos con motivo y usuario.
- Registrar reembolso cuando corresponda.
- Mantener historial.

### PWA
- Instalable desde navegador compatible.
- Cache de recursos.
- Indicador de conexión.
- Borradores offline limitados.

### Fiscal
- Preparación para SIFEN/e-Kuatia; implementación sujeta a verificación oficial.

## No funcionales

- Responsive desktop/tablet/móvil.
- UX táctil con objetivos de 44–48 px o mayores.
- POS debe permitir flujo frecuente con pocos toques.
- Rendimiento adecuado para una instalación de restaurante.
- Integridad de pedidos y pagos.
- Seguridad por rol.
- Backups y restauración.
- Accesibilidad básica, contraste y tipografía legible.
- Instalación y mantenimiento documentados.

## Fuera de alcance MVP

SaaS, multi-tenant, suscripciones, marketplace, delivery externo, contabilidad completa, compras avanzadas y CRM.
