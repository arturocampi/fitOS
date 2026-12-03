# Ajustes de históricos, informes y gráfico del diario

Fecha: 2026-11-10.

Actualización posterior: el gráfico por macros, los formatos de fechas y la ubicación de las importaciones se describen en [Preferencias y navegación](24-PREFERENCIAS-FECHAS-NAVEGACION.md). Este documento conserva la verificación del incremento anterior.

## Cambios entregados

- Mi cuerpo conserva la paginación y limita el alto de su tabla a `min(58dvh, 36rem)`, con scroll interno, encabezado fijo y acceso por teclado.
- La previsualización de CSV usa la misma altura limitada y mantiene su paginación de 50 registros.
- Los formularios corporales piden fecha, sin hora. Los registros diarios usan `measured_on`, disponible desde la migración anterior; no se precisan nuevas migraciones.
- Los instantes conocidos se conservan si no cambia la fecha. Listados, detalles y comparaciones corporales muestran únicamente el día.
- El importador MyFitnessPal toma kg/lb de las preferencias guardadas del perfil. La selección efectiva se calcula en backend; no exige un selector en pantalla y un campo de clientes antiguos no anula la preferencia.
- Mi cuerpo muestra músculo esquelético y enlaces a los informes vinculados, además de peso, grasa y procedencia.
- En el diario, ambas flechas se agrupan antes de la fecha y Gráfico aparece a su derecha, también en móvil.
- Gráfico abre un diálogo con barras de kcal por tipo de comida, total del día y tabla accesible. Incluye ingestas y resúmenes CSV; desconocidos siguen siendo desconocidos y cero sigue siendo cero. El cierre funciona con botón, fondo y Escape, devuelve el foco y restaura el scroll.

## Causa del informe del 10/11 y corrección

La inspección de solo lectura confirmó que el PDF estaba marcado como revisado y vinculado a una medición que contenía únicamente peso. La vinculación manual no había ejecutado la importación de métricas del OCR.

La lectura de PDF permite ahora completar los campos vacíos del registro ya vinculado. El borrador conserva los datos existentes y muestra los valores leídos como evidencia; la importación exige una confirmación adicional `complete_linked: true`. Se mantienen la fecha, los valores previos, notas y procedencia. Se rechaza cualquier cambio conflictivo y no se crea otro peso.

Para completar un informe previamente vinculado: abrir Revisar informe desde la medición en Mi cuerpo, pulsar Leer PDF y preparar medición, contrastar el borrador y marcar ambas confirmaciones. Después de importar, el mismo registro muestra las métricas añadidas.

No se han aplicado cambios automáticos a los valores personales del usuario: la revisión y confirmación del PDF siguen siendo obligatorias.

## Contratos y permisos

- POST/PATCH `/measurements` admiten `measured_on` o `measured_at`, mutuamente excluyentes. La entrada por fecha se valida contra el día local del perfil, incluido el horario de verano.
- Los filtros de fecha siguen usando `measured_on` cuando existe; los registros con instante conservan el filtrado en la zona del perfil.
- La fecha original de una importación CSV no se puede cambiar desde el formulario de edición.
- `/measurements` incluye los documentos propios precargados como `linked_documents: [{id,status}]`, sin rutas de almacenamiento ni datos de otros propietarios.
- La lectura de PDF devuelve `linked_measurement_values` cuando procede. La importación devuelve `created` y `updated` para distinguir creación, reutilización y completado del mismo registro.
- Completar requiere token válido, propiedad, fecha local compatible y confirmación expresa. Solo se escriben campos nulos y la operación sigue siendo transaccional.
- La preferencia de unidad se determina en servidor y queda ligada a la previsualización CSV. Cambiar las unidades o la zona obliga a revisar de nuevo antes de confirmar.
- El gráfico usa exclusivamente el diario privado ya autorizado; no añade endpoints ni estima calorías desde macros.

## Verificación

- Backend SQLite: 86 pruebas, 860 aserciones.
- Backend PostgreSQL 16: 86 pruebas, 860 aserciones en una base exclusiva que se eliminó al terminar.
- Pint PSR-12: 207 archivos, pasa.
- ESLint y TypeScript estricto: pasan.
- Vitest: 15 pruebas, pasan.
- Build Nuxt/Docker: pasa.
- Pruebas de navegador de la importación sobre una medición previamente vinculada: pasan en escritorio y móvil, sin duplicar registros.
- Pruebas de navegador de scroll, fecha sin hora, unidades automáticas, gráfico, valores cero, Escape y devolución de foco: pasan en escritorio y móvil.
- Regresión Playwright final: 10 pruebas, todas pasan en escritorio y móvil.
- Aplicación local actualizada; backend, frontend y PostgreSQL saludables.

Las pruebas de PDF y CSV utilizan archivos sintéticos y cuentas de prueba aisladas. La inspección del registro personal se limitó al estado del vínculo y a comprobar qué campos estaban presentes, sin exportar sus valores.

Comandos ejecutados mediante contenedores: `php vendor/bin/phpunit` con SQLite/PostgreSQL de pruebas, `php vendor/bin/pint`, `npm run lint`, `npm run typecheck`, `npm test`, `docker compose up -d --build backend frontend` y Playwright sobre `history-and-diary`, `document-import`, `myfitnesspal-import`, `phase-one` e `imperial-settings`.
