# Fase 3 · Vertical 1: informes personales

Fecha: 11/11/2026. Implementación local completa de la primera vertical de [Fase 3](32-PLAN-FASE-3.md).

## Uso

Abre **Informes** en el menú. Elige **Semanal**, **Mensual** o **Personalizado**, indica una fecha de referencia o un intervalo y pulsa **Generar vista previa**. Después puedes **Descargar PDF**. El informe reúne composición corporal, entrenamiento completado, nutrición y actividad con muestras, cobertura y metodología.

La semana va de lunes a domingo y el mes es natural. Una fecha de referencia selecciona su semana o mes. Los períodos actuales terminan hoy y muestran su condición de período en curso. El intervalo personalizado incluye ambos extremos y admite como máximo 92 días. Todo se interpreta en la zona del perfil y se presenta con sus unidades y formato de fecha.

Los cambios de filtros requieren generar otra vista previa. La descarga vuelve a calcular los datos propios y comprueba la huella de la vista previa; si cambian datos, preferencias o límites de período, devuelve 409 y pide regenerarla. No mantiene un archivo histórico en el servidor. El nombre descargado usa fechas ISO para que sea estable y ordenable.

## Cálculos y ausencias

- **Cuerpo:** primera y última muestra válida de cada métrica, fechas, fuente, tipo de valor, tamaño de muestra y variación. Una sola muestra no produce variación. La grasa porcentual cambia en puntos porcentuales. Se reutilizan las estimaciones de masa grasa/libre de grasa y el cálculo de IMC con la altura actual del perfil.
- **Entrenamiento:** las mismas reglas de Progreso: sesiones completadas, series de trabajo realizadas y volumen externo conocido. Cargas/repeticiones desconocidas no se convierten en cero; las series excluidas del volumen se cuentan explícitamente.
- **Nutrición:** snapshots históricos e importaciones CSV. El total de un nutriente requiere completitud en todos los días registrados; su media usa solo días registrados con ese nutriente completo y muestra el denominador. Un cero registrado es válido. Un día ausente no se cuenta como ingesta cero ni como cobertura completa.
- **Actividad:** pasos por fecha local, cardio por fecha local de inicio y sueño por fecha local de fin. Se usan los cálculos de Actividad, incluidas duraciones reales al cambiar de horario. Los solapamientos del sueño se suman como se registraron. La distancia total requiere valores en todas las sesiones de cardio.
- **Detalle diario:** solo días con algún registro, con valores desconocidos identificados por guiones. La cobertura también indica cuántos días del intervalo no tienen registros.

La salida es descriptiva. No calcula déficit/gasto ni propone ajustes automáticos. Las reglas, intervenciones e IA de las siguientes verticales siguen pendientes.

## Privacidad y límites

Los endpoints solo usan al usuario autenticado y activo. No aceptan `user_id`/`owner_id`; los administradores conservan el mismo aislamiento sobre los informes personales. No incluyen informes subidos, notas privadas, nombres de alimentos o ejercicios, correo ni datos de otras cuentas: reúnen agregados, fuentes y el nombre del propietario.

Generación y descarga tienen un límite conjunto de diez solicitudes por minuto y usuario. Antes de cargar datos se comprueba un máximo de 5000 registros relacionados en el período: mediciones, sesiones/ejercicios/series, ingestas/items/resúmenes importados y actividad. Un período que supera el límite se rechaza con 422 y debe acortarse; no se entrega un resumen parcial silencioso.

La lectura usa una transacción y una instantánea de lectura repetible en PostgreSQL. Los conjuntos se cargan en bloque y los días se agrupan en memoria, sin una consulta por día. El PDF se devuelve como adjunto privado con `no-store` y `nosniff`. No se crea una tabla ni se guardan PDFs permanentes, enlaces públicos o copias en Documentos.

Se usa [Dompdf](https://github.com/dompdf/dompdf), fijado en `composer.lock` a 3.1.6, con DejaVu Sans local. Recursos remotos, PHP incrustado y JavaScript están desactivados; solo se permite el protocolo de archivo limitado al directorio de fuentes. Las entradas se escapan con Blade. Los temporales se eliminan al terminar; la caché contiene fuentes, no informes personales. El PDF mantiene fondo claro para impresión, independientemente del tema de la web.

## Evidencia

| Criterio del plan | Evidencia |
|---|---|
| Calendarios, bisiestos, límite de año y período actual | `PersonalReportTest::test_calendar_bounds_handle_year_leap_month_and_current_periods` |
| Fechas, intervalo y límites | Validaciones y prueba de 5001 registros; límite real de frecuencia |
| Muestras y variaciones por métrica | Prueba de primera/última muestra válida y fechas sin hora |
| Solo entrenamiento completado y volumen conocido | Series de calentamiento, sin realizar y sesiones canceladas/en curso excluidas |
| Snapshots, CSV, ceros, nulos y denominadores | Prueba combinada de alimentos modificados, días incompletos y resumen CSV con cero |
| Actividad y cambios de horario | Pasos cero, distancia incompleta y sueño del cambio horario de marzo |
| PDF real y preferencias | Lectura con `pdftotext`, Unicode, libras, fechas MM/DD/YYYY y exportación vacía |
| Permisos | Cuenta ajena, administrador, cuenta desactivada e inyección de propietario |
| Descarga local y entradas escapadas | Nombre con etiqueta HTML tratado como texto; sin PDF persistente |
| Cambios entre vista previa y PDF | 409 tras editar una medición o las unidades |
| Interfaz y descarga | Playwright en desktop/móvil, PDF guardado, vista vacía y regeneración |
| Regresión y calidad | Suites, migraciones, Pint, ESLint, TypeScript, Vitest y builds ejecutados |

Resultados: **154 pruebas / 1348 aserciones de backend** en SQLite y PostgreSQL 16; **15 migraciones** con rollback individual/reaplicación; **24 pruebas unitarias frontend**. Los dos casos de informes y doce recorridos relacionados de navegador verifican preferencias, PDF importado, sesión/descarga existente, aislamiento, navegación responsive de catorce secciones y temas. Composer valida el manifiesto y no detectó avisos de vulnerabilidad al comprobar el lock en esta entrega.

La vista previa y el PDF de tres páginas se revisaron visualmente con datos sintéticos. Las pruebas de navegador usan Chromium. No se afirma una auditoría completa de accesibilidad ni compatibilidad física con todos los navegadores.

## Repetición

Se usa `docker-compose.audit.yml`, sin volúmenes personales ni puertos publicados. El test de informes crea sus cuentas y registros mediante la interfaz y la API reales; no necesita el fixture administrativo.

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml up -d --build --wait
docker run --rm --network container:fitos-audit-backend-1 \
  -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble \
  npx playwright test reports
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down
```

Para actualizar la instalación Docker, `docker compose up -d --build backend frontend`. En instalación nativa hay que ejecutar `composer install` con el lock actualizado. No hay migraciones nuevas para esta vertical.

## Activación local

Se reconstruyeron backend y frontend y se activaron con `docker compose up -d --no-build --wait backend frontend`. Los tres servicios quedaron saludables. Los recuentos de usuarios, mediciones, documentos, entrenamientos, ingestas y pasos permanecieron iguales antes y después. `/up` y `/reports` respondieron 200; ambos endpoints de informes rechazaron solicitudes sin sesión con 401. El proyecto de auditoría se retiró al terminar, conservando los volúmenes de la instalación habitual.
