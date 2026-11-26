# Fase 01 — Instalación, configuración y usuarios (completada)

## Objetivo
Dejar una instalación individual lista para usarse desde el panel: branding, idioma, moneda, usuarios y auditoría, sin credenciales por defecto.

## Tareas
- [x] Crear aplicación Laravel 13 y configuración de entorno.
- [x] Preparar migraciones iniciales y seeders.
- [x] Crear perfil del restaurante: nombre, logo, colores, datos, moneda base, idioma y zona horaria.
- [x] Crear autenticación y recuperación de contraseña.
- [x] Implementar roles simples Administrador, Cajero, Mozo y Cocina; Gerente opcional.
- [x] Crear sidebar administrativo responsive.
- [x] Crear auditoría para acciones sensibles.
- [x] Documentar instalación en dominio con HTTPS y backups (`docs/INSTALLATION.md`).
- [x] Crear comando seguro `app:create-admin`.

## Criterios de aceptación
- [x] Instalación individual sin tenants ni `tenant_id`.
- [x] Primer administrador creado de forma segura.
- [x] Panel usable en desktop y tablet.
- [x] Pruebas automatizadas ejecutadas: 33 pruebas, 117 aserciones, 0 fallos.
- [x] ROADMAP.md y CHANGELOG.md actualizados.

## Entregables
- Base de datos `leo_restaurant_v2` (sin datos de otras instalaciones).
- Panel: Inicio, Configuración, Usuarios, Auditoría y Mi perfil.
- Componentes Volt para autenticación, dashboard, ajustes, usuarios, auditoría y perfil.
- Enums: `UserRole`, `Currency` y `AuditEvent`.
- Servicio `AuditLogger` y middleware `SetLocale` / `EnsureUserIsActive`.
- Traducciones en `lang/es`, `lang/en` y `lang/ko`.

## No incluido en esta fase
- Catálogo, mesas, pedidos, cocina, pagos, impresión, PWA ni SIFEN.

Siguiente fase: `PHASE_02.md`.
