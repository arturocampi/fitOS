# Documentos InBody y flujo de importación

## Fase 1: flujo real sin OCR
1. Seleccionar PDF/JPG/JPEG/PNG.
2. Validar tamaño configurable (p. ej. 10 MB), MIME real y permisos.
3. Guardar en almacenamiento privado con nombre interno aleatorio.
4. Persistir metadatos, hash SHA-256 y propietario.
5. Mostrar estado `review_required` y formulario para transcribir valores.
6. Crear o vincular una medición **del mismo usuario**.
7. Confirmar y marcar `completed` al finalizar la revisión manual.
8. Permitir descargar/eliminar con autorización.

## Estados
`uploaded`, `processing`, `review_required`, `completed`, `failed`. En Fase 1 no utilizar `processing` salvo que exista procesamiento real. No inferir fecha de medición desde fecha de subida.

## Extensión de lectura local implementada el 2026-11-10

El usuario solicitó anticipar la lectura de sus informes con un patrón fijo. El ejemplo recibido corresponde a Arboleaf y contiene imágenes, no texto PDF. Se implementaron `MeasurementExtractionService`, el DTO `MeasurementExtraction` y el proveedor `ArboleafPdfExtractionService` con Poppler, PHP GD y Tesseract locales.

Desde la revisión de un documento PDF, una acción explícita prepara fecha/hora y métricas en un borrador editable. Se conservan las evidencias numéricas por campo y avisos de lectura; todos requieren revisión, sin inventar un porcentaje de confianza. Las ausencias quedan vacías. El agua expresada en litros se señala y no se convierte a kg.

La confirmación usa un token ligado al usuario, documento, hash y zona durante 30 minutos. Crea o reutiliza una medición propia y vincula el documento en la misma transacción. Se validan unidades, fechas, números, permisos y duplicados. No se sobrescriben mediciones conflictivas y se conserva la transcripción manual. [Detalles y verificación](22-IMPORTACION-PDF-COMPOSICION.md).

## Seguridad adicional
No confiar en extensiones; inspeccionar MIME y tamaño; limitar almacenamiento; sanitizar nombres mostrados; no exponer rutas; evitar renderizar contenido activo no confiable en el navegador. La descarga debe usar cabeceras seguras.
