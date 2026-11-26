# ADR-0001 — Instalación individual, no multi-tenant

- Estado: Aprobado
- Fecha: 2026-11-25
- Reemplaza: cualquier decisión anterior de multi-tenancy compartido

## Contexto
El producto debe ser fácil de instalar en el dominio de un restaurante y no debe convertirse en un SaaS complejo.

## Decisión
Cada restaurante tendrá una instalación independiente de Leo Restaurant, con base de datos, archivos, usuarios y configuración propios.

## Consecuencias
- No implementar tenants, `tenant_id`, planes ni suscripciones.
- El white label se configura dentro de cada instalación.
- El despliegue y las actualizaciones deben ser reproducibles.
- Leo Systems podrá mantener varias instalaciones, pero no habrá un panel central en el MVP.
- Menor complejidad operativa y de desarrollo.
