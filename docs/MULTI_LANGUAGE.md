# Idiomas

Idiomas iniciales: español (es), inglés (en) y coreano (ko).

- Español como idioma predeterminado inicial.
- Traducciones de interfaz mediante archivos de idioma de Laravel.
- Productos/categorías con campos traducibles; si falta traducción, mostrar idioma predeterminado.
- No traducir nombres comerciales automáticamente sin revisión.
- Formato de fecha, hora y número según locale.
- Coreano requiere fuente compatible y pruebas de caracteres en PDF/impresión.
- La selección de idioma puede ser por usuario/dispositivo; configuración global define el fallback.

## Implementado en Fase 01

- Idiomas disponibles en la interfaz: `es`, `en` y `ko`, con selector en la barra superior y en la pantalla de login.
- La preferencia se guarda en sesión (`locale`) y se aplica con el middleware `SetLocale`.
- El perfil del restaurante define el idioma inicial y el idioma de fallback está en `.env`.
- Existen archivos de traducción en `lang/es`, `lang/en` y `lang/ko` para interfaz, autenticación, roles, monedas, auditoría, panel, ajustes, usuarios, perfil y validación.
- En la Fase 02 se traducen nombres y descripciones de categorías, productos, grupos de adicionales, adicionales y métodos de pago.
- La tabla `translations` guarda traducciones por locale y clave; el idioma base del restaurante actúa como fallback final.
- La vista previa del catálogo respeta el idioma activo de sesión.
