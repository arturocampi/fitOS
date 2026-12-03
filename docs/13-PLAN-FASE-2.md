# Plan propuesto para Fase 2

Estado: **aprobado el 2026-11-09, cierre transversal superado el 2026-11-10**. Las Verticales 1–8 están implementadas y verificadas. [Evidencias del cierre](27-CIERRE-FASE-2.md).

## Progreso

- [x] Vertical 1 — Biblioteca personal de ejercicios.
- [x] Vertical 2 — Planes, días y ejercicios planificados.
- [x] Vertical 3 — Sesiones reales y series.
- [x] Vertical 4 — Volumen y récords estimados.
- [x] Vertical 5 — Alimentos y raciones.
- [x] Vertical 6 — Comidas reutilizables.
- [x] Vertical 7 — Diario nutricional y objetivos macro.
- [x] Vertical 8 — Actividad manual.
- [x] Cierre transversal: regresión, permisos, fechas, navegación y documentación.

## Objetivo y límites

Fase 2 añadirá entrenamiento, nutrición y actividad manual mediante verticales completas. Cada vertical debe entregar datos persistidos, API autorizada, interfaz responsive, pruebas y documentación antes de comenzar la siguiente.

Se mantienen las decisiones de Fase 1: Laravel 13, PostgreSQL 16, Sanctum, Nuxt 3, TypeScript estricto, zona horaria del perfil, BIGINT, respuestas privadas y aislamiento por propietario. Las ampliaciones de `/api/v1` serán aditivas. No se introducirán servicios externos, wearables, IA, recomendaciones automáticas, OCR, notificaciones, datos precargados ni cambios automáticos de planes u objetivos.

## Secuencia recomendada

| Orden | Vertical | Valor entregado | Dependencia |
|---:|---|---|---|
| 1 | Biblioteca personal de ejercicios | Crear y mantener ejercicios propios con músculo principal y equipo | Fase 1 |
| 2 | Planes, días y ejercicios planificados | Construir rutinas ordenadas y reutilizables | Vertical 1 |
| 3 | Sesiones reales y series | Ejecutar una rutina conservando un snapshot histórico | Vertical 2 |
| 4 | Volumen y récords estimados | Consultar progreso de entrenamiento sin modificar cargas | Vertical 3 |
| 5 | Alimentos y raciones | Mantener una biblioteca nutricional personal | Fase 1 |
| 6 | Comidas reutilizables | Combinar alimentos y calcular valores conocidos | Vertical 5 |
| 7 | Diario nutricional y objetivos macro | Registrar ingestas mediante snapshots y compararlas con objetivos | Verticales 5–6 |
| 8 | Actividad manual | Registrar pasos, cardio y sueño sin simular sincronizaciones | Fase 1 |

Después de las ocho verticales habrá un cierre transversal: regresión completa de Fase 1, navegación, documentación, rendimiento, privacidad y E2E integrado. No será una excusa para dejar incompleta una vertical anterior.

## Vertical 1 — Biblioteca personal de ejercicios

### Migración y dominio

- Tabla `exercises`: `id`, `user_id`, nombre, grupo muscular principal, equipo, instrucciones opcionales, `is_active` y timestamps. Zona y grupos secundarios fueron retirados por decisión explícita del producto antes de cerrar la Vertical 2.
- Índices por propietario, estado, nombre, músculo y equipo. Cascada al borrar la cuenta.
- Catálogos de músculo y equipo como valores de dominio validados en código. No crear tablas configurables sin una necesidad real.
- Todos los ejercicios son privados. No habrá seed de ejercicios ni catálogo global presentado como real.

### API y UX

- CRUD paginado bajo `/api/v1/training/exercises`.
- Filtros por texto, estado, músculo y equipo; orden estable.
- Página `/training/exercises` con búsqueda, filtros, formulario, edición confirmada, archivo/reactivación y estados vacío, carga y error.
- La navegación de Fase 2 deberá agruparse; no añadir enlaces hasta desbordar la cuadrícula móvil actual.

### Pruebas y aceptación

- Form Request, Resource, Policy, Service cuando exista una regla de dominio, factory y pruebas SQLite/PostgreSQL.
- Dos usuarios no pueden listar, ver, editar ni archivar ejercicios ajenos.
- Los filtros y la paginación devuelven únicamente datos propios.
- Nombres, taxonomías y campos opcionales se validan.
- La UI funciona con teclado, móvil y escritorio, y no contiene datos de muestra en producción.

## Vertical 2 — Planes, días y ejercicios planificados

### Migraciones y dominio

- `training_plans`: propietario, nombre, descripción opcional y estado explícito (`draft`, `active`, `archived`).
- `training_days`: plan, nombre, posición y notas opcionales.
- `planned_exercises`: día, ejercicio propio, posición, series objetivo, rango de repeticiones, carga externa objetivo, esfuerzo objetivo y descanso.
- Claves foráneas e índices por propietario indirecto y orden. Las posiciones se actualizan en transacción.

### API y UX

- CRUD de planes; CRUD anidado de días y ejercicios planificados.
- Endpoint transaccional de reordenación que recibe la secuencia completa y rechaza IDs ajenos o duplicados.
- Página `/training/plans` con constructor de rutina y reordenación manual explícita. No se agrupa por zona ni se reordena automáticamente.
- Activar, archivar o reorganizar requiere acción explícita. No desactivar otros planes automáticamente.

### Pruebas y aceptación

- Un plan conserva días y ejercicios en orden determinista después de recargar.
- No se puede vincular un ejercicio, día o plan de otro usuario.
- Rangos, descansos, series, RIR/RPE y posiciones inválidas devuelven 422.
- Ninguna acción automática altera el orden; solo la secuencia enviada explícitamente lo cambia.
- Archivar un plan no borra su estructura ni modifica sesiones existentes.

## Vertical 3 — Sesiones reales, ejercicios y series

### Migraciones y dominio

- `workout_sessions`: propietario, referencias opcionales a plan/día, inicio, fin, estado y notas.
- `workout_exercises`: sesión, referencia opcional al ejercicio y snapshot de nombre, músculo principal, equipo, orden y prescripción planificada.
- `workout_sets`: ejercicio de sesión, posición, tipo de serie, carga externa opcional, repeticiones, RIR o RPE, descanso y marca de completado.
- Al iniciar desde un día se copiará toda la rutina en una transacción. Cambiar o archivar el plan después no altera el snapshot.

### API y UX

- Crear sesión vacía o desde un día; consultar historial y detalle; editar, completar o cancelar explícitamente.
- CRUD anidado de ejercicios y series mientras la sesión sea editable.
- Página `/training/sessions` y vista de ejecución con controles táctiles, guardado visible y recuperación de errores sin duplicar series.
- No se sugerirán ni incrementarán cargas automáticamente.

### Pruebas y aceptación

- El snapshot permanece igual tras editar el ejercicio o el plan original.
- Completar/cancelar exige una petición explícita; no se infiere por abandonar la página.
- Carga, repeticiones, esfuerzo y descansos se validan sin convertir ausencias en cero.
- Reintentos o doble clic no duplican el inicio de una sesión ni una serie guardada.
- Historial y operaciones quedan aislados entre dos usuarios.

## Vertical 4 — Volumen y récords estimados

### Dominio, API y UX

- Servicios de consulta; no crear tablas de caché en esta fase sin medir una necesidad.
- Volumen externo = suma de `carga_kg × repeticiones` en series de trabajo completadas con carga conocida.
- Una serie sin carga externa no se convierte en volumen usando el peso corporal del usuario.
- 1RM estimado mediante una fórmula documentada y limitada a un rango de repeticiones aprobado; siempre se etiquetará como estimación.
- Endpoints `/api/v1/training/analytics` y `/api/v1/training/records` con intervalo, ejercicio y zona horaria.
- Página `/training/progress` con filtros, ECharts importado de forma selectiva y tabla alternativa accesible.

### Pruebas y aceptación

- Volumen, récord por carga, mejor serie y 1RM estimado se verifican con nulos, ceros, calentamientos y fechas límite.
- Los resultados usan únicamente sesiones completadas del propietario.
- No se presenta un 1RM estimado como levantamiento real ni se prescribe la siguiente carga.
- Los gráficos conservan puntos ausentes y no interpolan observaciones inexistentes.

## Vertical 5 — Biblioteca personal de alimentos y raciones

### Migraciones y dominio

- `foods`: propietario, nombre, marca opcional y valores por 100 g de energía, proteína, carbohidratos, grasa y fibra.
- `food_servings`: alimento, nombre de ración y gramos positivos.
- Nutrientes desconocidos permanecen `null`; no se convierten silenciosamente en cero.

### API, UX, pruebas y aceptación

- CRUD y filtros bajo `/api/v1/nutrition/foods`, con raciones anidadas.
- Página `/nutrition/foods` con edición explícita y presentación por 100 g/ración.
- Aislamiento multiusuario, decimales, límites, paginación, valores opcionales y recálculo de raciones probados en SQLite y PostgreSQL.
- No se consulta ni precarga una base externa de alimentos.

## Vertical 6 — Comidas reutilizables

### Migraciones y dominio

- `meal_templates`: propietario, nombre y notas.
- `meal_template_items`: comida, alimento propio, ración opcional, gramos y posición.
- Los totales del template se calculan con los valores actuales del alimento y declaran si algún nutriente está incompleto.

### API, UX, pruebas y aceptación

- CRUD bajo `/api/v1/nutrition/meals`, ítems anidados y reordenación transaccional.
- Constructor en `/nutrition/meals` con totales visibles antes de guardar.
- No se pueden vincular alimentos o raciones ajenos.
- Editar un alimento actualiza la previsualización del template, pero no cambia ingestas históricas creadas anteriormente.

## Vertical 7 — Diario nutricional y objetivos macro

### Migraciones y dominio

- `nutrition_targets`: propietario, intervalo de fechas y objetivos opcionales de energía, proteína, carbohidratos, grasa y fibra.
- `food_intakes`: propietario, instante, tipo/nombre de comida y referencia opcional a un template.
- `food_intake_items`: referencia opcional al alimento más snapshot de nombre, gramos y valores nutricionales usados al registrar.
- Los objetivos nutricionales son un recurso nuevo. No ampliar `goals.metric_key`, porque su contrato actual representa métricas corporales.

### API y UX

- CRUD de objetivos e ingestas; consulta diaria en la zona del perfil bajo `/api/v1/nutrition/daily?date=YYYY-MM-DD`.
- Registrar un alimento o una comida copia el snapshot en una transacción.
- Página `/nutrition` con selector de día, ingestas, totales conocidos, indicador de datos incompletos y comparación neutral con el objetivo.
- No estimar gasto, déficit ni recomendaciones alimentarias.

### Pruebas y aceptación

- Cambiar o archivar un alimento/template no altera días históricos.
- Los límites de día respetan la zona horaria y cambios de horario.
- Un nutriente desconocido produce total incompleto, no un cero engañoso.
- Editar o borrar una ingesta requiere confirmación y nunca modifica el template original.
- Objetivos e ingestas ajenos son inaccesibles.

## Vertical 8 — Actividad manual

### Migraciones y dominio

- `daily_step_logs`: propietario, fecha local única, pasos, fuente `manual` y notas.
- `cardio_sessions`: propietario, tipo, inicio, duración, distancia y pulso opcionales, fuente y notas.
- `sleep_logs`: propietario, inicio y fin, calidad opcional y notas; duración derivada, no duplicada.
- Índices por propietario y fecha/instante. Timestamps UTC; fecha diaria interpretada en la zona del perfil.

### API, UX, pruebas y aceptación

- CRUD y filtros bajo `/api/v1/activity/steps`, `/cardio` y `/sleep`; resumen por intervalo.
- Página `/activity` con pestañas accesibles, entrada manual, histórico y gráficos/tablas.
- Pasos, duración, distancia, orden temporal y rangos de pulso se validan; el sueño puede cruzar medianoche.
- La interfaz identifica toda fuente como manual y no muestra conexiones ficticias con wearables.
- Resumen y recursos quedan aislados por usuario y respetan la zona horaria.

## Cierre transversal de Fase 2

Antes de declarar terminada la fase:

- Ejecutar backend en SQLite y PostgreSQL, rollback/reaplicación de cada migración, Pint, ESLint, TypeScript, Vitest, build y Playwright.
- Repetir flujos con dos usuarios y comprobar cada recurso anidado, listado, resumen y gráfico.
- Mantener los 18 criterios de Fase 1 sin cambios de contrato ni pérdida de datos.
- Revisar navegación a 360 px y escritorio. La navegación actual debe convertirse en grupos o menú; no ocultar módulos ni depender de scroll horizontal.
- Auditar nulos, zonas horarias, índices, N+1, respuestas privadas, CSRF, ausencia de servicios externos y ausencia de datos demo en producción.
- Actualizar README, contrato API, decisiones y operaciones. Crear checklist formal de Fase 2 y un prompt separado de auditoría.

## Decisiones abiertas y recomendación

| Decisión | Recomendación provisional | Momento límite |
|---|---|---|
| Propiedad de ejercicios y alimentos | Bibliotecas privadas por usuario; sin catálogo global | Antes de vertical 1 |
| Taxonomías de músculo/equipo | Listas validadas en código y documentadas; migrables más adelante | Resuelta en vertical 1 |
| Borrado de catálogos usados | Archivar por defecto; borrar físicamente solo registros sin referencias | Antes de vertical 1 |
| Orden de rutina | Reordenación manual explícita; sin agrupación automática por zona | Resuelta en vertical 2 |
| Escala de esfuerzo | Plan permite RIR o RPE; una serie no guarda ambas simultáneamente | Antes de vertical 2 |
| Carga corporal | `load_kg` representa carga externa; `null` es desconocida y 0 es explícito | Antes de vertical 3 |
| Edición de sesiones completadas | Permitida con confirmación; recalcular consultas, sin autoajustes | Antes de vertical 3 |
| Fórmula de 1RM | Epley, solo con carga positiva y 1–10 repeticiones, claramente estimada | Antes de vertical 4 |
| Nutrientes ausentes | Conservar `null` y marcar totales incompletos | Antes de vertical 5 |
| Calorías declaradas frente a calculadas | Conservar las declaradas; mostrar discrepancia sin sobrescribir | Antes de vertical 5 |
| Sueño manual | Inicio y fin obligatorios; duración derivada; permitir cruce de medianoche | Antes de vertical 8 |

## Riesgos de compatibilidad

- La navegación móvil actual está diseñada para cinco enlaces; añadir módulos directamente produciría saturación.
- `goals` está acoplado a métricas corporales. Reutilizarlo para macros rompería validación y semántica de Fase 1.
- Los snapshots duplican datos deliberadamente. Deben conservarse al editar o archivar catálogos y planes.
- PostgreSQL y SQLite deben interpretar del mismo modo JSON, decimales, claves foráneas y ordenaciones; evitar índices o restricciones exclusivas de un motor sin alternativa probada.
- Los nuevos gráficos pueden aumentar el bundle ya advertido por Vite. Cargar páginas/gráficos por ruta y mantener imports selectivos.
- Rutinas, comidas y sesiones tienen escrituras compuestas; requieren transacciones, orden estable y protección frente a envíos duplicados.
- Fechas diarias y timestamps no son intercambiables: nutrición/pasos usan fecha local; sesiones/cardio/sueño usan instantes UTC representados en la zona del perfil.
- Los agregados deben distinguir datos desconocidos de cero para no fabricar volumen, nutrientes o actividad.

## Aprobación y avance

La secuencia y las recomendaciones provisionales fueron aprobadas. Las Verticales 1–8 y su cierre transversal están completos en el entorno local. La auditoría de Fase 2 conserva los criterios de Fase 1, verifica contratos y permisos y documenta sus límites. El siguiente incremento es preparar el alcance de Fase 3. [Verificación de actividad](25-VERIFICACION-VERTICAL-8-FASE-2.md), [cierre transversal](27-CIERRE-FASE-2.md) y [prompt para repetir la auditoría](../prompts/04-REVISAR-FASE-2.md).
