# Registro de fuentes SIFEN

Fuentes oficiales localizadas el 2026-11-26. **No se ha iniciado la implementación fiscal.** Antes de diseñar XML, CDC, firma o endpoints, un responsable debe leer los documentos completos y validar la versión vigente con la DNIT y un profesional tributario.

| Documento | Versión/fecha según fuente | URL oficial | Revisado por | Notas |
|---|---|---|---|---|
| Manual técnico SIFEN | “Versión 150” según nombre de archivo; confirmar vigencia | https://www.dnit.gov.py/documents/20123/420592/Manual+T%C3%A9cnico+Versi%C3%B3n+150.pdf | Pendiente de lectura íntegra | Fuente primaria de esquema, CDC y eventos. No citar versiones sin verificar. |
| Portal e-Kuatia / SIFEN | Documento oficial vigente | https://www.dnit.gov.py/web/e-kuatia | Pendiente | Panorama general del sistema y servicios. |
| Desarrollo de software (DNIT) | Documento oficial | https://www.dnit.gov.py/web/e-kuatia/desarrollo-de-software | Pendiente | Requisitos para desarrolladores; revisar antes de elegir adaptador. |
| Preguntas frecuentes e-Kuatia | Documento oficial | https://www.dnit.gov.py/web/e-kuatia/preguntas-frecuentes/-/categories/2705058 | Pendiente | Aclara modelo operativo y roles de proveedores tecnológicos. |
| Guía de pruebas Fase de Voluntariedad Abierta | Según URL, publicación 2023 | https://dnit.gov.py/documents/20123/424160/Gu%C3%ADa+de+Pruebas+Fase+de+Voluntariedad+Abierta+para+el+Sistema+Integrado+de+Facturaci%C3%B3n+Electr%C3%B3nica+Nacional.pdf/e5f90cba-c4e4-5c99-30df-53d2dd54ce58?t=1687295358175 | Pendiente | Ambiente de pruebas, datos de prueba, RUC/Timbrado/CSC. |
| Guía de pruebas e-kuatia | Según URL, publicación 2026 | https://www.dnit.gov.py/documents/20123/424160/Guia+de+Pruebas+para+e-kuatia.pdf/715a15bf-d866-afe3-49e2-c10e05242c95?t=1770659877488 | Pendiente | Certificado cualificado de firma electrónica. |
| Resolución General N° 05/18 | Documento oficial | https://dnit.gov.py/en/web/portal-institucional/w/resolucion-general-n-05-18-1 | Pendiente | Define Kuatia DE y requisitos generales. |
| Resolución General N° 23/19 | Documento oficial | https://dnit.gov.py/web/portal-institucional/w/resolucion-general-n-23-19 | Pendiente | Define SIFEN y documentos electrónicos. |
| Res. General DNIT N° 21/2024 — Anexo VII | Publicación 2024/2025 según URL | https://dnit.gov.py/documents/20123/796215/Res.+General+DNIT+N%C2%B0+21_2024-Anexo+VII.pdf/7adcc224-aeff-21a9-7386-cd4a7accd02f?t=1736351466183 | Pendiente | Contiene grupo de obligatoriedad; verificar fechas y RUC alcanzados. |
| Res. General DNIT N° 21/2024 — Anexo VIII | Publicación 2024/2025 según URL | https://dnit.gov.py/documents/20123/796215/Res.+General+DNIT+N%C2%B0+21_2024-Anexo+VIII.pdf/875da120-8f70-0f81-27b3-da8174efe683?t=1736351466583 | Pendiente | Contiene grupo de obligatoriedad; verificar fechas y RUC alcanzados. |

## Reglas para esta fase

- No implementar endpoints, XML, CDC, firma, numeración ni estados fiscales con estos datos.
- No usar blogs o ejemplos de terceros como normativa.
- Confirmar la versión vigente del manual y la obligatoriedad aplicable al RUC del restaurante.
- El adaptador fiscal será un módulo aislado, posterior a la operación de mesas, cocina y caja.
- La precuenta comercial no se llama factura ni documento tributario.
