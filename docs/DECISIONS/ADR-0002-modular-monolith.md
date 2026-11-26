# ADR-0002 — Monolito modular sencillo

- Estado: Aprobado
- Fecha: 2026-11-25

## Decisión
Usar Laravel como monolito modular. Mantener módulos lógicos en una sola aplicación y base de datos por instalación.

## Motivo
El objetivo es entregar un sistema práctico, fácil de instalar y mantener. Microservicios y una infraestructura distribuida no aportan valor al MVP.

## Consecuencias
- Laravel, Livewire y MySQL.
- Redis/Reverb no son obligatorios para iniciar.
- Colas y broadcasting se agregan solo cuando el caso lo justifique.
- Separar dominios por responsabilidad sin crear capas innecesarias.
