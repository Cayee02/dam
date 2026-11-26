# Coding Standards

- Seguir PSR-12 y convenciones Laravel.
- Nombres de clases/métodos/variables en inglés.
- Un caso de uso por Action cuando mejore claridad.
- DTOs tipados para límites entre módulos.
- Enums para estados estables; no usar strings mágicos dispersos.
- Value objects para Money, Currency, ExchangeRate e IdempotencyKey cuando corresponda.
- Dinero como decimal/string decimal, no float.
- Fechas UTC en backend; convertir en presentación.
- Validación y autorización en servidor.
- Policies para recursos; middleware para contexto transversal.
- Queries explícitas y con índices adecuados.
- Evitar N+1.
- No ocultar lógica de negocio en observers mágicos.
- Eventos para notificación; Outbox para entrega durable.
- Logs estructurados con correlation_id.
- Pruebas nombradas por comportamiento.
- Comentarios explican por qué, no repiten qué hace el código.
