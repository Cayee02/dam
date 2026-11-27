# Menú DAM — importación al catálogo

El catálogo de producción procede de `DAM MENU NOVO(A).pdf` (27 páginas, restaurante DAM). El menú está cargado en el sistema como categorías y productos reales, con precios, traducciones y fotos.

## Resultado de la importación

- **13 categorías** activas.
- **74 productos** activos.
- **62 fotos** asignadas; el resto quedó sin foto porque el PDF no las incorpora de forma separable.
- Moneda base de los precios: **guaraníes (PYG)**.
- Idiomas cargados: español (nombre original), inglés y coreano.

## Comando de importación

```powershell
php artisan app:import-dam-menu --replace
```

- Sin `--replace`, crea o actualiza las categorías y los platos del menú DAM sin tocar otros datos.
- Con `--replace`, además desactiva los productos y categorías que no pertenecen al menú DAM (por ejemplo, los platos de demostración).
- Es idempotente: se puede ejecutar las veces que sea necesario.
- Los datos están en `database/data/dam-menu.php`.
- Las fotos están en `storage/app/public/products/dam/` y se sirven en `/storage/products/dam/...`.

Si se cambia un precio o un nombre en el PDF, editar `database/data/dam-menu.php` y volver a ejecutar el comando.

## Cómo se extrajeron las fotos

1. Se leyó el PDF con `pdfjs-dist` (Node.js).
2. Se extrajeron las imágenes incrustadas en cada página.
3. Se descartaron fondos, texturas, logos y elementos decorativos.
4. Se ordenaron las fotos de arriba abajo según su posición en la página para asociarlas con los platos.
5. Se convirtieron a JPEG (máximo 1000 px, calidad 80) y se guardaron en `storage/app/public/products/dam/`.

## Advertencias

- **Revisión visual pendiente:** en las páginas de collage (La Noria y los combos de Hot Pot) hay varias fotos por plato. La foto asignada es representativa, no necesariamente la del plato exacto. El personal debe revisarlas desde **Configuración → Productos** y cambiar las que no correspondan.
- **Nombres coreanos:** el PDF no expone el texto coreano de forma legible (los caracteres se extraen como `?`). Los nombres en coreano se transcribieron manualmente y conviene validarlos con el restaurante.
- **Precios sin nombre:** en la página 24 del PDF aparecen dos importes (119.000 y 175.000) cuyos nombres no se pudieron leer. No se agregaron productos inventarios. Si son ingredientes del Hot Pot, confirmar cuáles son y añadirlos a `database/data/dam-menu.php`.
- **Banchan:** se cargó con precio 0 porque el PDF indica que se sirve de cortesía. El arroz es cortesía en el almuerzo con pedido de carne; esa regla comercial no está automatizada y debe comunicarse al personal.

## Verificación

```powershell
php artisan test --filter=DamMenuImportTest
php artisan test
php artisan app:preflight
```

El catálogo se visualiza en **Configuración → Productos** y en el POS táctil al abrir una mesa.
