# ADR-0005 — Localización ES/EN/KO y dinero decimal

- Estado: Aprobado
- Fecha: 2026-11-26
- Relacionado: Fase 01, Fase 02, `docs/MULTI_LANGUAGE.md`, `docs/MULTI_CURRENCY.md`

## Contexto

El restaurante atiende clientes y personal que pueden usar español, inglés o coreano. También necesita cobrar en guaraníes, dólares y reales. La interfaz debe estar preparada desde el inicio, aunque el catálogo traducible y las tasas de cambio se completen en la Fase 02.

## Decisión

1. **Idiomas:** español (`es`), inglés (`en`) y coreano (`ko`). El idioma predeterminado de la instalación se configura en el perfil del restaurante. El usuario puede cambiar el idioma de la interfaz; la preferencia se guarda en sesión.
2. **Traducciones:** archivos de idioma de Laravel para la interfaz. Los nombres de productos y categorías se traducirán en la Fase 02. Si falta una traducción, se usa el idioma predeterminado.
3. **Monedas:** `PYG` (Gs.), `USD` ($) y `BRL` (R$). La moneda base se configura en el perfil. Cada moneda define su escala decimal:
   - PYG: 0 decimales.
   - USD: 2 decimales.
   - BRL: 2 decimales.
4. **Dinero:** se usa `DECIMAL` en base de datos y cadenas decimales en PHP. Nunca `float`/`double` para importes.
5. **Tasas:** las tasas de cambio, su historial y la moneda de cada pago se implementan en la Fase 02/05. La Fase 01 solo define la moneda base y el formato de presentación.
6. **Redondeo:** la regla definitiva por moneda se documenta y aprueba antes de implementar pagos multimoneda. No se recalcularán operaciones históricas con tasas nuevas.

## Consecuencias

- La interfaz debe soportar textos más largos en coreano sin romper botones táctiles.
- Las pruebas deben cubrir formato de PYG sin decimales y USD/BRL con dos decimales.
- La impresión de caracteres coreanos se valida en la Fase 04/09 con hardware real.
- El código no debe asumir que todos los importes tienen dos decimales.
