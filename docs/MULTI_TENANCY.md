# Modelo de instalación — reemplaza multi-tenancy

Este documento reemplaza cualquier diseño multi-tenant de versiones anteriores.

Leo Restaurant es una aplicación de instalación individual:
- Una instalación = un restaurante.
- Una base de datos propia.
- Un dominio/subdominio propio.
- Usuarios, archivos, branding y configuración propios.
- No existe `tenant_id`, tenant resolver ni base de datos compartida entre restaurantes.
- No hay panel SaaS, suscripciones ni administración central.

El white label se resuelve con ajustes de la instalación: nombre comercial, logo, colores, favicon, datos de contacto e idioma predeterminado.

Si Leo Systems instala el producto para otro restaurante, crea otra instalación independiente. La actualización de código puede compartirse como paquete/versionado, pero los datos nunca se mezclan.
