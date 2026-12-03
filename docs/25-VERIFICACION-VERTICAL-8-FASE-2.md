# Vertical 8 de Fase 2 · Actividad manual

Fecha: 2026-11-10.

## Alcance

- Pantalla privada `/activity`, con pestañas Pasos, Cardio y Sueño. Teclado: flechas, Inicio y Fin; panel y pestaña asociados mediante ARIA.
- Alta, edición y eliminación de registros propios. Modificaciones históricas y borrados requieren confirmación explícita. Estados vacío, carga y error sin datos de muestra.
- Pasos diarios: fecha local, entero 0–200000 y notas. Registro único por usuario/día, sin sobrescribir conflictos.
- Cardio completado: caminar, correr, ciclismo, natación, remo, elíptica, senderismo u otro; inicio, duración, distancia y pulsos medio/máximo opcionales.
- Sueño: inicio/fin, calidad percibida opcional 1–5 y notas. Duración derivada, con cruce de medianoche y cambios de horario.
- Histórico paginado con scroll limitado a pantalla, filtros inclusivos y resumen de hasta 366 días con gráfico y tabla alternativa por tipo.
- Fuente manual. No se conectan wearables, no se importa el CSV de ejercicios, no se estima gasto ni se generan recomendaciones.

## Fechas y unidades

Los pasos conservan su fecha civil aunque cambie la zona del perfil. Los horarios se guardan UTC y se presentan en la zona del usuario. El cardio cuenta en el día de inicio; el sueño cuenta íntegramente en el día en que termina, sin dividir la noche entre días.

La API usa segundos de duración y km canónicos. La interfaz permite minutos para cardio, muestra horas para sueño y convierte km a millas según Ajustes. Todas las fechas siguen DD/MM/YYYY o MM/DD/YYYY. Si solo se editan otros campos, se conservan los segundos e instantes originales, también en horas repetidas de otoño.

Los días sin registros son null y huecos en el gráfico; cero pasos es conocido. Las medias de pasos/sueño usan solo días registrados. Una distancia desconocida impide presentar una suma completa; se indica cuántas sesiones tienen distancia. Las siestas y los períodos que terminan el mismo día se suman. Los períodos de sueño superpuestos se suman tal como fueron registrados; la pantalla explica que deben revisarse para evitar duplicidades.

## Validación y persistencia

La migración reversible `2026_11_10_000010_create_manual_activity_tables` crea `daily_step_logs`, `cardio_sessions` y `sleep_logs`, con claves BIGINT, propietario, cascadas e índices temporales. No se duplica la duración del sueño en almacenamiento.

Cardio admite 1–86400 segundos, distancia opcional 0–2000 km y pulsos opcionales enteros 30–250 lpm, máximo no menor que medio. El final derivado debe haber pasado. Sueño admite 60–86400 segundos, con fin posterior al inicio y no futuro. Son límites de entrada, sin interpretación médica. Los horarios exigen ISO 8601 con zona; el formulario rechaza horas locales inexistentes por cambio de horario.

Form Requests, Resources, Policies, factories y ActivityService. Las escrituras se serializan por usuario y los invariantes se comprueban en transacción sobre el estado combinado, incluyendo PATCH parciales. UUID estable por alta de cardio/sueño: reintentar devuelve el registro inicial sin sobrescribir. Los pasos usan la clave única usuario/día.

## API y privacidad

Endpoints bajo `/api/v1`, con sesión Sanctum, CSRF y respuestas privadas:

- GET/POST `/activity/steps`; GET/PATCH/DELETE `/activity/steps/{step}`.
- GET/POST `/activity/cardio`; GET/PATCH/DELETE `/activity/cardio/{cardio}`.
- GET/POST `/activity/sleep`; GET/PATCH/DELETE `/activity/sleep/{sleep}`.
- GET `/activity/summary?from=YYYY-MM-DD&to=YYYY-MM-DD`; ambos límites obligatorios, máximo 366 días inclusive.

Listados con `from`, `to`, `page`, `per_page` (máximo 100), orden fecha/instante e ID descendentes. El resumen agrega el intervalo completo, independientemente de la página. Cada operación se aísla por propietario. No se añaden servicios externos ni dependencias.

Archivos principales: modelos/Policies/Requests/Resources/Controllers de actividad, `ActivityService.php`, migración `000010`, factories y pruebas; `frontend/pages/activity.vue`, `ActivityForm.vue`, `ActivityChart.client.vue`, `services/activity.ts`, navegación y conversión de distancia en `services/units.ts`.

## Verificación

- Backend SQLite: 116 pruebas, 1024 aserciones; `composer test` correcto.
- Backend PostgreSQL 16: 116 pruebas, 1024 aserciones. Se creó una base exclusiva, se verificó rollback/reaplicación de la última migración y se eliminó al terminar.
- Tests nuevos de backend: CRUD de los tres recursos, aislamiento de propietario, cascadas, paginación, valores inválidos, fecha civil estable, instantes UTC, DST, medias sobre días registrados, nulos/ceros y reintentos sin duplicar.
- Pint PSR-12: 234 archivos, `composer lint` correcto.
- ESLint y TypeScript estricto: correctos.
- Vitest: 24 pruebas correctas, incluyendo conversión de millas, conservación de instantes al editar y duración con cambios de horario.
- Playwright: 2 recorridos de actividad y 10 de regresión correctos en escritorio y móvil. El recorrido de actividad se repitió tras acotar el selector de confirmación para distinguirlo del estado de carga simultáneo.
- Build Nuxt/Docker correcto; migración aplicada y tres servicios saludables. No se crearon registros de muestra en la cuenta del usuario.

Pruebas de navegador y revisión visual sobre cuentas y datos sintéticos: alta/edición de pasos, cardio y sueño, recarga, foco/teclado de pestañas, fecha preferida, distancias imperiales, gráfico/tabla y borrado. Se comprueba además la regresión de Fase 1, preferencias, ajustes imperiales, diario y sesiones reales de entrenamiento, en escritorio y 360 px. El selector de estado del test se acota a la confirmación de guardado, porque puede coexistir con el estado de carga del histórico.

Comandos ejecutados mediante contenedores: `composer test`, `composer lint`, `php vendor/bin/phpunit` con PostgreSQL de pruebas, `php artisan migrate:rollback --step=1 --force`, `php artisan migrate --force`, `npm run lint`, `npm run typecheck`, `npm test`, `docker compose up -d --build backend frontend`, `docker compose up -d --build --no-deps frontend` y `npx playwright test activity phase-one imperial-settings display-preferences nutrition-diary workout-sessions`.

Siguiente paso del plan: cierre transversal formal de Fase 2. Esta entrega completa la Vertical 8; no declara terminada la auditoría de toda la fase.
