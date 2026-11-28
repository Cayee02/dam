# Fase 10 — Smart Dining: códigos QR de mesa

## Objetivo
Generar un identificador seguro por mesa, gestionarlo desde el panel y permitir descargar/imprimir los códigos, sin tocar el flujo POS existente.

## Estado
**Implementada y probada.** Siguiente: Fase 11 (portal público y menú digital).

## Decisiones técnicas
- Librería `endroid/qr-code` ^6.0 (justificación: generar QR con corrección de errores y logo es un algoritmo complejo; reimplementarlo sería fragile). Única dependencia nueva.
- Tabla nueva `table_qr_codes` en lugar de columnas en `dining_tables`: permite revocar/regenerar y conservar historial y métricas por código.
- Token aleatorio de 48 caracteres (`Str::random`), nunca el ID numérico de la mesa.
- `DiningTable::activeQr()` reutiliza la mesa existente; no se crea un segundo catálogo de mesas.
- PDF generado con `PdfDocument` extendido para incrustar imágenes PNG.

## Implementado
- [x] Migración `table_qr_codes`.
- [x] Enums `TableQrStatus` y modelo `TableQrCode` con `url()`.
- [x] `TableQrService`: generar individual/masivo, revocar, registrar escaneo, PNG con logo y PDF con todas las mesas.
- [x] Controlador `TableQrController` para PNG y PDF (gate `manage-dining`).
- [x] Componente Volt `dining.qr-codes` con generación, regeneración, descarga y revocación.
- [x] Accesos desde dashboard y desde `dining.tables` (sin añadir enlaces al sidebar).
- [x] Traducciones ES/EN/KO en `smart_dining.php` y `navigation.php`.
- [x] Pruebas: token seguro, regeneración revoca anterior, generación masiva, revocación, PNG/PDF y permisos.

## Pendiente de validación real
- [ ] Imprimir el PDF en soportes físicos y comprobar lectura con cámara de Android/iPhone.
- [ ] Confirmar que el logo del restaurante se lee correctamente incrustado en el QR.

## Criterio de cierre
La fase se cierra cuando los códigos impresos abran el portal en dispositivos reales (Fase 11) y las pruebas de lectura estén documentadas en `docs/PRUEBAS_REALES.md`.
