# Menú en PDF del portal

El menú impreso (`DAM MENU NOVO（A）.pdf`, ~72 MB) se incorporó como archivo estático del proyecto para que viaje en cada despliegue y no dependa de la configuración de la base de datos.

## Ubicación

- Archivo: `public/menus/menu.pdf`
- URL pública: `/menus/menu.pdf`
- Ruta configurable: `config('restaurant.menu_pdf.path')` (por defecto `menus/menu.pdf`)
- Tamaño máximo de carga: `config('restaurant.menu_pdf.max_kb')` (por defecto 102400 KB = 100 MB)
- Disco de Laravel: `menu_pdf` en `config/filesystems.php`, apuntando a `public/menus`

No se agregó ninguna columna a la base de datos: el nombre del archivo es fijo y predecible. Para migrar, basta con copiar el proyecto **incluyendo `public/menus/`**.

## Administración

En **Configuración → Menú en PDF** (`/settings`, requiere `manage-settings`) se puede:

- Subir un PDF nuevo (sólo `application/pdf`, máximo 100 MB). Al guardar, reemplaza `public/menus/menu.pdf`.
- Ver el PDF actual en una pestaña nueva.
- Ver el estado "Menú PDF disponible en el portal" cuando el archivo existe.

El reemplazo queda registrado en la auditoría (`settings.updated`, descripción `Menu PDF replaced`).

> Si el servidor tiene límites PHP bajos, subir un PDF de este tamaño requiere aumentar `upload_max_filesize` y `post_max_size` (y el límite de carga de Livewire). El archivo incluido en el proyecto no depende de esos límites.

## Portal del cliente

- En la bienvenida (`/mesa/{token}`): botón grande **Ver menú PDF**, junto a **Ver menú** y **Ver mi consumo**.
- En el menú digital (`/mesa/{token}/menu`): enlace **Ver menú PDF** cerca del buscador.

El PDF se abre en una pestaña nueva con el visor nativo del navegador, que ya ofrece paginación, zoom, búsqueda y descarga. No se agregó una librería de renderizado de PDF: se aprovecha el visor del navegador y el PDF original conserva su presentación.

## Seguridad

- Validación de tipo MIME y extensión en servidor; se rechaza cualquier archivo que no sea PDF.
- Nombre de archivo fijo: el visitante no puede elegir la ruta de destino.
- El enlace usa `target="_blank" rel="noopener noreferrer"`.
- No se almacena contenido sensible en el PDF ni se expone acceso de escritura a los clientes.
