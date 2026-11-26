# Changelog

## 2.2.0 — 2026-11-26
- Fase 02 completada: catálogo con categorías, productos con foto, adicionales y stock/costo opcionales.
- Traducciones ES/EN/KO de categorías, productos, grupos y opciones con fallback al idioma base.
- Tasas de cambio por par de monedas, conversión inversa automática y probador de conversión sin guardar.
- Métodos de pago seedados y gestionables (efectivo, tarjeta, PIX, transferencia y otros).
- Vista previa del catálogo con tarjetas táctiles, nombre y precio.
- Servicios `CurrencyService` y `ProductPricingService` con decimales y validación de grupos de adicionales.
- Seed opcional `DemoCatalogSeeder` con platos coreanos de ejemplo.
- Pruebas ampliadas a 59 casos, 178 aserciones, 0 fallos.

## 2.1.0 — 2026-11-26
- Implementada la base real del sistema con Laravel 13, Livewire 4, Volt y Bootstrap 5.
- Fase 00 cerrada con decisiones, estados y preguntas abiertas documentadas; sin prototipo separado.
- Fase 01 completada: configuración white label, logo y colores, autenticación, recuperación de contraseña, roles, sidebar y auditoría.
- Idiomas ES/EN/KO en la interfaz y formato decimal de PYG/USD/BRL sin uso de float.
- Roles fijos con enum y Gates; usuario inactivo sin acceso; comando seguro `app:create-admin`.
- Base MySQL nueva `leo_restaurant_v2`, sin tablas ni campos multi-tenant.
- Panel responsive para desktop y tablet con 33 pruebas automatizadas en verde.

## 2.0.0 — 2026-11-25
- Cambio de producto: instalación individual en dominio propio; ya no es SaaS.
- Eliminado el enfoque multi-tenant y el panel central de restaurantes.
- Simplificada arquitectura a monolito modular Laravel.
- UX táctil como prioridad: ticket a la izquierda y catálogo a la derecha.
- Impresión del navegador/KDS primero; Print Bridge queda como opción futura.
- Offline limitado a recursos y borradores; pagos/caja/fiscal requieren conexión.
- Roadmap reorganizado para priorizar instalación, mesas, pedidos, cocina y caja.

## 1.0.0 — 2026-11-24
- Documentación inicial del producto.
