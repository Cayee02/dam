# Fase 09 — Pruebas, instalación y lanzamiento

## Objetivo
Dejar la instalación lista para producción con verificación automática, checklist, documentación de pruebas reales y plan de rollback.

## Estado

**Implementación de software completada.** Quedan pendientes las pruebas que requieren hardware real, dominio y personal del restaurante; no se marcan como completadas sin evidencia. Ver `docs/PRUEBAS_REALES.md`.

## Tareas completadas

- [x] Comando `php artisan app:preflight` con verificaciones de entorno, base, storage, assets, usuarios y fiscal.
- [x] `docs/CHECKLIST_PRODUCCION.md` con pasos de servidor, seguridad, respaldo, operación, PWA y rollback.
- [x] `docs/PRUEBAS_REALES.md` con matriz de pruebas pendientes y criterio de cierre del piloto.
- [x] Visor de documentación dentro de la aplicación (`/docs`) con búsqueda, índice, copia de código e impresión.
- [x] Acceso al manual desde el menú de usuario, debajo de **Mi perfil**.
- [x] Manual completo (`docs/MANUAL.md`) y guía rápida (`docs/GUIA_RAPIDA.md`).
- [x] Pruebas automatizadas: 155 casos, 457 aserciones, 0 fallos.

## Tareas pendientes de evidencia real

- [ ] Prueba de operación completa con tablet real.
- [ ] Pruebas con impresoras térmicas 58/80 mm y caracteres coreanos.
- [ ] Pruebas de carga razonables para una instalación.
- [ ] Backup y restauración en el servidor real.
- [ ] HTTPS, cron, colas y hardening en dominio real.
- [ ] Piloto en restaurante y corrección de fricciones de UX.
- [ ] Aprobación final del restaurante.

## Criterio de cierre

La fase se cierra cuando `docs/PRUEBAS_REALES.md` no tenga resultados pendientes, no existan fallos críticos abiertos y el restaurante apruebe el piloto. Mientras tanto, el estado documentado es: **listo para producción, pendiente de validación real**.
