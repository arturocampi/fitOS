# Lectura e importación local de PDF de composición corporal

Fecha: 2026-11-10. Alcance implementado: plantilla española Arboleaf aportada por el usuario, exportada como imágenes dentro del PDF.

## Flujo

1. Subir el PDF desde Documentos; permanece privado y pendiente de revisión.
2. Pulsar Revisar y «Leer PDF y preparar medición».
3. Contrastar fecha/hora, zona y valores con el PDF descargado; corregir el borrador cuando sea necesario.
4. Marcar la confirmación de revisión y pulsar «Confirmar e importar medición».
5. Consultar la medición en Mi cuerpo; el informe queda vinculado y revisado en la misma transacción.

Leer o descartar el borrador no crea mediciones. La revisión manual original sigue disponible para otros patrones y para cualquier PDF que no pueda procesarse.

Si el documento ya estaba vinculado a una medición que solo tenía el peso, el borrador conserva los valores existentes y propone las métricas que faltan. Una confirmación adicional permite completar únicamente los campos vacíos del mismo registro, sin cambiar su fecha ni crear otro peso. Los datos incompatibles se rechazan. Mi cuerpo incluye enlaces directos para revisar los informes de cada medición.

## Campos y límites

Se leen fecha/hora del informe, peso, grasa corporal porcentual, masa grasa, masa libre de grasa (LBM), músculo esquelético, metabolismo basal y nivel de grasa visceral. El agua corporal aparece en litros en esta plantilla, mientras FitOS espera kg: se conserva una advertencia y no se rellena automáticamente ese campo.

No se importan diagnósticos, recomendaciones, objetivos, altura, edad, sexo ni análisis segmentarios. No se deduce una hora desde el nombre del archivo ni desde su subida. Los datos de bioimpedancia son estimaciones; no se interpretan clínicamente.

La lectura está acotada a una imagen de la primera página con proporciones de esta plantilla, resolución mínima 900×1500 y máximo de 10 millones de píxeles. Se valida el contenido mediante anclas y regiones relativas a la imagen, manteniendo compatibilidad con sus márgenes PDF. Un patrón distinto o una lectura ambigua requiere revisión o transcripción manual; no se afirma compatibilidad universal con informes InBody.

## Implementación y privacidad

- Interfaz `MeasurementExtractionService`, DTO `MeasurementExtraction`, proveedor local `ArboleafPdfExtractionService` y parser `ArboleafReportParser`.
- Poppler recupera la imagen, GD recorta regiones y Tesseract realiza OCR local con español/inglés. No se introducen servicios externos ni dependencias Composer adicionales.
- Todos los valores detectados requieren revisión. Los campos ausentes o ambiguos quedan null y no se adivinan caracteres numéricos ni rangos de referencia.
- Las evidencias devueltas son números/unidades de las celdas, sin texto completo ni identidad del informe. No se fabrica un porcentaje de confianza.
- Autorización de propietario para lectura e importación, sesión Sanctum, CSRF y respuestas privadas. Lecturas limitadas a tres por minuto por usuario y procesos con 40 segundos combinados como máximo.
- Temporales aleatorios privados con permisos 0700 y limpieza en `finally`. El PDF original se conserva en almacenamiento privado y no se publica.
- Token cifrado y autenticado de revisión, con propósito específico, usuario, documento, SHA-256 y zona; caduca a los 30 minutos.
- Confirmación explícita y validación completa antes de escribir. Se serializa por usuario y se crea/vincula una medición en una transacción.
- Reintentos y copias idénticas reutilizan la medición si coinciden los datos; las coincidencias conflictivas se rechazan sin sobrescribir. Si hay otros registros ese día, el borrador avisa para que el usuario revise posibles duplicados.
- No se necesitan migraciones: se reutilizan los documentos y mediciones existentes.

## Verificación

Se contrastó la extracción local sobre el PDF personal recibido con su contenido visual: siete métricas compatibles y fecha/hora reconocidas, agua en litros señalada. Se hizo únicamente lectura, sin insertar sus datos en cuentas ni copiar el archivo a fixtures. El PDF personal de la raíz está ignorado por Git.

Las pruebas automatizadas utilizan un PDF sintético generado desde cero mediante `Tests\Support\ArboleafPdfFixture`; no contiene capturas ni datos personales del informe original. La misma muestra sintética permite verificar OCR real en backend y navegador.

- Suite backend SQLite: 83 pruebas, 827 aserciones.
- Suite backend PostgreSQL 16: 83 pruebas, 827 aserciones; base exclusiva eliminada al terminar.
- Tests de parser e importación: 13 pruebas, 85 aserciones dentro de las suites anteriores.
- TypeScript estricto y ESLint: pasan.
- Vitest: 14 pruebas, pasan.
- Pint: 206 archivos revisados.
- Build Nuxt/Docker: pasa; permanece el aviso no bloqueante del chunk ECharts de 500,13 kB.
- Playwright: 8 pruebas en escritorio y móvil, que cubren OCR/importación de PDF, Fase 1, unidades imperiales e importación CSV; pasan con API/PostgreSQL reales.
- Docker Compose: tres servicios saludables; sin cambios de esquema adicionales.

Comandos ejecutados mediante contenedores: `composer test`, `php vendor/bin/phpunit` con PostgreSQL exclusivo de pruebas, `php vendor/bin/pint`, `npm run lint`, `npm run typecheck`, `npm test`, `npx playwright test tests/e2e/document-import.spec.ts tests/e2e/phase-one.spec.ts tests/e2e/myfitnesspal-import.spec.ts tests/e2e/imperial-settings.spec.ts` y `docker compose up -d --build backend frontend`. El procedimiento y comandos de inicio se mantienen en README.
