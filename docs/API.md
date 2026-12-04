# API FitOS v1

Contrato implementado. Base local `http://localhost:8000/api/v1`. JSON con `Accept: application/json`. Sesión Sanctum y CSRF; no bearer tokens. `php artisan route:list --path=api` permite comprobar las rutas. La suite `PhaseOneTest` verifica contratos, errores y permisos.

## Sesión

| Método | Ruta | Entrada / respuesta |
|---|---|---|
| GET | `/sanctum/csrf-cookie` (sin prefijo API) | 204; inicia cookies de sesión y XSRF |
| POST | `/register` | `name`, `email`, `password`, `password_confirmation`; 201 `{data: User}` |
| POST | `/login` | `email`, `password`, `remember` boolean opcional; 200 `{data: User}` |
| POST | `/logout` | sesión requerida; 204 |
| GET | `/me` | 200 `{data: {id,name,email,role,is_active,profile}}` |
| GET | `/site` | Pública; 200 `{data: {default_theme: "dark"\|"light"}}`; no expone usuarios, versiones ni datos privados |
| PATCH | `/me/profile` | `height_cm`, `birth_date`, `sex_at_birth`, `timezone`, `unit_system`, `date_format`, `theme`, `imported_meal_names`; 200 usuario |
| GET | `/me/imported-meal-names` | 200 `{data: ["nombre original", ...]}`; nombres distintos importados por el usuario autenticado |

Contraseña de registro: 12 o más caracteres, letras y números, máximo 72 bytes (bcrypt). Emails normalizados a minúsculas. Perfil inicial: altura/fecha/sexo null, `Europe/Madrid`, `metric`. `unit_system` admite `metric|imperial`; `birth_date` es `YYYY-MM-DD` desde 1900 hasta hoy; `sex_at_birth` admite `female|male|intersex|prefer_not_to_say` o null. El peso no forma parte del perfil: se registra como medición fechada. API y base conservan kg/cm canónicos; la UI convierte a lb/in.

No se devuelve contraseña ni ID de sesión. Cookies y cabecera CSRF son obligatorias en escrituras desde el frontend configurado. `remember: true` crea la cookie persistente de recuerdo de Laravel. La cookie de sesión ordinaria expira al cerrar el navegador; una pestaña cerrada no equivale a cerrar el navegador. El control para mostrar la contraseña actúa únicamente en el navegador y no cambia el valor enviado.

`date_format` admite `DD/MM/YYYY` (valor inicial) o `MM/DD/YYYY`. Es una preferencia de presentación: la API conserva fechas de calendario `YYYY-MM-DD` e instantes ISO 8601 UTC. `imported_meal_names` es un mapa JSON de nombre original exacto a nombre personalizado (máximo 150 caracteres) o null. Se recortan espacios; vacío/null recupera el original. Solo admite nombres importados por esa cuenta o ya guardados en sus preferencias. La actualización del mapa es explícita y no modifica datos nutricionales ni claves de deduplicación. Ejemplo: `{"imported_meal_names":{"Meal 1":"Desayuno","Meal 2":null}}`.

## Recursos

`profile.theme` admite `dark` (valor inicial, FitOS actual) o `light` (Claro esencial). Se cambia con `PATCH /me/profile` enviando, por ejemplo, `{"theme":"light"}`. Omitirlo conserva la preferencia; null y otros valores devuelven 422. Requiere sesión y CSRF, se guarda exclusivamente en el perfil autenticado y se devuelve también en `/me`, login y registro. No modifica métricas ni las otras preferencias del perfil.

`profile.uses_site_theme` es de solo lectura: las cuentas nuevas siguen el tema del sitio hasta que eligen uno personal. `profile.theme` devuelve siempre el tema efectivo. Las elecciones anteriores a la administración se conservan como personales. En registro y perfil se prohíben `role` e `is_active`; el perfil también prohíbe escribir `uses_site_theme` directamente. Las cuentas desactivadas no pueden iniciar sesión ni usar los recursos protegidos; sus sesiones y tokens de recuerdo se revocan. Un usuario no obtiene permisos sobre los registros de salud de otros usuarios por ser administrador.

## Administración

Todas estas rutas requieren sesión, cuenta activa y `role: admin`; las escrituras requieren también CSRF. El rol se comprueba en servidor en cada solicitud y de nuevo después del bloqueo para las mutaciones. Las listas están paginadas (20 por defecto, máximo 100).

| Método | Ruta | Contenido |
|---|---|---|
| GET | `/admin/summary` | Totales de usuarios, usuarios activos, administradores activos, documentos y bytes documentales |
| GET | `/admin/users` | Solo `id,name,email,role,is_active,admin_version,created_at`; filtros `search`, `role=user\|admin`, `status=active\|inactive` |
| PATCH | `/admin/users/{id}` | `expected_version` obligatorio; uno o ambos de `role=user\|admin` e `is_active` boolean |
| GET | `/admin/settings` | `{data: {default_theme,version}}` |
| PATCH | `/admin/settings` | `default_theme=dark\|light`, `expected_version` obligatorio |
| GET | `/admin/audit` | Actor, destino, acción, cambios `from/to` y fecha; filtro `action=user.updated\|user.promoted\|site.theme_updated` |

Una versión desactualizada devuelve **409** sin aplicar cambios. Quitar el rol o desactivar al último administrador activo devuelve **422**, incluso ante peticiones simultáneas. Cambios de permisos/estado, revocación de sesiones y registro administrativo se guardan en la misma transacción. Un cambio sin diferencias no genera una entrada adicional. No hay endpoints para borrar cuentas, editar datos de salud ajenos, consultar contraseñas ni modificar/eliminar el registro administrativo. El alta inicial de administrador se realiza mediante el comando local documentado en operaciones.

## Recursos privados

Todas las rutas siguientes requieren sesión. En PATCH se envían solo los campos a cambiar; omitir conserva y null vacía un campo nullable. `user_id` nunca se acepta del cliente. Las listas paginadas devuelven `data`, `links`, `meta`, con `page>=1` y `per_page` 1–100 (20 por defecto). El listado de planes devuelve toda la estructura propia bajo `data`, sin paginación.

| Recurso | Rutas | Detalles |
|---|---|---|
| Mediciones | GET/POST `/measurements`; GET/PATCH/DELETE `/measurements/{id}` | Crear 201, leer/editar 200, borrar 204. Listado descendente por instante e ID |
| Comparación | GET `/measurements/compare?first_id=A&second_id=B` | IDs distintos y propios; `data.first`, `data.second`, `data.differences` |
| Dashboard | GET `/dashboard?from=YYYY-MM-DD&to=YYYY-MM-DD` | `data.latest`, `differences`, `series`, `active_goals`, `count` |
| Objetivos | GET/POST `/goals`; GET/PATCH/DELETE `/goals/{id}` | Paginación por ID descendente, estados explícitos |
| Documentos | GET/POST `/documents`; GET/PATCH/DELETE `/documents/{id}` | POST multipart, listado por ID descendente |
| Descarga | GET `/documents/{id}/download` | Adjunto binario autorizado; nunca URL pública |
| Lectura PDF | POST `/documents/{id}/extraction` | Borrador de OCR local de la plantilla Arboleaf; no crea mediciones |
| Importación PDF | POST `/documents/{id}/import` | Datos revisados y confirmados; medición y vínculo transaccionales |
| Ejercicios | GET/POST `/training/exercises`; GET/PATCH/DELETE `/training/exercises/{id}` | Biblioteca privada, paginada y ordenada por nombre |
| Rutinas | GET/POST `/training/plans`; GET/PATCH/DELETE `/training/plans/{id}` | Planes privados con estructura anidada completa |
| Entrenamientos | GET/POST `/training/sessions`; GET/PATCH/DELETE `/training/sessions/{id}` | Sesiones privadas con snapshots, ejercicios y series reales |
| Analítica de entrenamiento | GET `/training/analytics`; GET `/training/records` | Volumen externo y mejores registros de sesiones completadas |
| Alimentos | GET/POST `/nutrition/foods`; GET/PATCH/DELETE `/nutrition/foods/{id}` | Biblioteca nutricional privada, paginada, con raciones anidadas |
| Comidas | GET/POST `/nutrition/meals`; GET/PATCH/DELETE `/nutrition/meals/{id}` | Plantillas privadas, paginadas, con alimentos y totales actuales |
| Objetivos nutricionales | GET/POST `/nutrition/targets`; GET/PATCH/DELETE `/nutrition/targets/{id}` | Períodos privados no solapados con nutrientes opcionales |
| Ingestas | GET/POST `/nutrition/intakes`; GET/PATCH/DELETE `/nutrition/intakes/{id}` | Diario privado con snapshots históricos e ítems anidados |
| Resumen nutricional diario | GET `/nutrition/daily?date=YYYY-MM-DD` | Ingestas, totales, completitud y comparación neutral en la zona del perfil |
| Importación MyFitnessPal | POST `/imports/myfitnesspal/preview`; POST `/imports/myfitnesspal/confirm` | CSV multipart, revisión previa y confirmación ligada al usuario y archivos |
| Comidas importadas | DELETE `/nutrition/imported-meals/{id}` | Elimina un resumen propio de MyFitnessPal; 204 |

El listado de mediciones admite `from`/`to` inclusive, interpretados en la zona del perfil y convertidos a UTC. Las listas de objetivos y documentos admiten paginación, sin filtros temporales implementados. Dashboard no se pagina: serie ascendente con valores nulos conservados. `latest` y `differences` son null cuando no hay suficientes lecturas. Fechas de captura y creación se devuelven ISO 8601 UTC; fechas de calendario, `YYYY-MM-DD`.

### Actividad manual · Vertical 8

CRUD autenticado: GET/POST `/activity/steps`, `/activity/cardio`, `/activity/sleep`; GET/PATCH/DELETE de cada uno con `/{id}`. Los listados usan `from`, `to`, `page`, `per_page` (1–100), con orden descendente por fecha/instante e ID. Notas opcionales hasta 5000 caracteres y `source_type: manual`; otros orígenes se rechazan.

- Pasos: `logged_on` (`YYYY-MM-DD`, no futuro en la zona del perfil), `steps` (entero 0–200000). Fecha única por propietario; duplicados devuelven 422 sin sobrescribir.
- Cardio: `client_request_id` UUID al crear, `activity_type` (`walking|running|cycling|swimming|rowing|elliptical|hiking|other`), `started_at` ISO con zona, `duration_seconds` (entero 1–86400). Opcionales `distance_km` (0–2000, hasta 3 decimales), `average_heart_rate` y `maximum_heart_rate` (enteros 30–250). Máximo no menor que medio; el final derivado no puede ser futuro.
- Sueño: `client_request_id` UUID al crear, `started_at`, `ended_at` ISO con zona; `quality` opcional/null (entero 1–5). Duración derivada de 60–86400 segundos, con fin posterior al inicio y no futuro. Respuesta incluye `duration_seconds`, no editable.
- PATCH valida el estado combinado con los campos existentes; UUID no editable. Reintentar POST cardio/sueño con el mismo UUID del propietario devuelve el registro guardado sin sobrescribir. POST 201, GET/PATCH 200, DELETE 204.

GET `/activity/summary?from=YYYY-MM-DD&to=YYYY-MM-DD` requiere ambos límites, inclusivos y de hasta 366 días. Respuesta `{data:{from,to,timezone,steps,cardio,sleep,series}}`:

- `steps`: `recorded_days`, `total_steps`, `average_steps`.
- `cardio`: `sessions`, `total_duration_seconds`, `total_distance_km`, `known_distance_sessions`.
- `sleep`: `logs`, `recorded_days`, `total_duration_seconds`, `average_hours_per_recorded_day`.
- `series`: una fila por día, `{date,steps,cardio_duration_seconds,cardio_distance_km,sleep_duration_seconds}`. Ausencias null; ceros registrados se conservan.

Pasos filtra por su fecha original; cardio por día local de inicio; sueño por día local de fin. Los períodos no se recortan al cruzar medianoche. Las medias usan solo días registrados; si alguna sesión desconoce su distancia, la suma correspondiente es null. [Alcance y metodología](25-VERIFICACION-VERTICAL-8-FASE-2.md).

### Medición

POST requiere `measured_on` (`YYYY-MM-DD`) o `measured_at` (ISO 8601 con zona), mutuamente excluyentes, y al menos una métrica. El formulario de Mi cuerpo usa exclusivamente la fecha `measured_on`; el contrato con instante permanece disponible para lecturas con hora conocida. Valores opcionales numéricos: `weight_kg`, `body_fat_percent`, `fat_mass_kg`, `skeletal_muscle_kg`, `lean_mass_kg`, `body_water_kg`, `basal_metabolic_rate_kcal`, `visceral_fat_level`, `waist_cm`, `chest_cm`, `arm_cm`, `thigh_cm`. `source_type`: `manual` (por defecto), `inbody`, `scale`, `report`. `notes`: texto/null, máximo 5000.

```json
{"measured_at":"2026-01-02T08:00:00+01:00","weight_kg":77.2,"body_fat_percent":15,"source_type":"manual"}
```

Respuesta `data` incluye ID, instante UTC, `measurement_date` local, columnas originales, procedencia, notas, `created_at` y `metrics`. Ejemplo de una entrada de `metrics`:

```json
{"fat_mass_kg":{"value":11.58,"unit":"kg","kind":"estimated"}}
```

Las columnas originales permanecen null si no se proporcionaron. En `metrics` se añaden los cálculos disponibles (incluido `bmi`). Las diferencias tienen `{absolute, relative_percent, unit}`, con null si faltan entradas; `unit: "pp"` para grasa porcentual. B−A respeta el orden de los IDs enviados, no los reordena.

Las mediciones importadas desde CSV añaden `time_precision: "date"` y `source_type: "myfitnesspal_csv"`. En ellas `measurement_date` es el día original del CSV y no cambia al modificar la zona del perfil. `measured_at` es un anclaje técnico UTC para compatibilidad histórica, no una hora observada; la UI muestra solo la fecha. Se permite editar valores y notas, conservando la fecha y procedencia de importación. Los nuevos registros manuales con `measured_on` también tienen precisión diaria; los registros con hora conocida conservan su instante y `time_precision: "datetime"`.

El listado y detalle de mediciones incluyen `linked_documents` con IDs y estados de sus documentos privados para abrir la revisión correspondiente. Se cargan en una consulta de relación, sin exponer rutas de archivos. Editar valores sin cambiar la fecha no modifica el instante ya existente. Las fechas originales del CSV permanecen protegidas.

### Ejercicio

POST requiere `name`, `primary_muscle_group` y `equipment`. `instructions` es opcional y `is_active` permite archivar/reactivar. Los nombres son únicos por usuario. Zona y grupos musculares secundarios se retiraron del contrato porque no aportaban valor al flujo de creación.

El listado acepta `q`, `status=active|archived|all`, `muscle_group`, `equipment`, `page` y `per_page`. Por defecto solo devuelve activos. Las taxonomías válidas se mantienen en `ExerciseTaxonomy` y se reflejan en las tarjetas visuales de la interfaz. Un ejercicio ajeno devuelve 403 en rutas ligadas; nunca aparece en listados o filtros. DELETE es definitivo y requiere confirmación en la UI, pero devuelve 422 si el ejercicio está referenciado por una rutina; el flujo habitual usa archivo/reactivación.

### Rutina

`training_plans` tiene `name`, `description` opcional y `status`: `draft`, `active` o `archived`. Activar o archivar un plan no cambia otros planes. La respuesta siempre incluye sus `days` por posición y cada `planned_exercises` con el ejercicio de biblioteca asociado.

| Método | Ruta | Entrada principal |
|---|---|---|
| POST | `/training/plans/{plan}/days` | `name`, `notes` opcional |
| PATCH/DELETE | `/training/days/{day}` | edición o borrado del día propio |
| PUT | `/training/plans/{plan}/days/reorder` | `ids`: secuencia completa, propia y sin duplicados |
| POST | `/training/days/{day}/exercises` | prescripción completa |
| PATCH/DELETE | `/training/planned-exercises/{id}` | edición o retirada de la rutina |
| PUT | `/training/days/{day}/exercises/reorder` | `ids`: secuencia completa, propia y sin duplicados |

Una prescripción requiere `exercise_id`, `target_sets` (1–100), `target_reps_min` y `target_reps_max` (1–1000 y máximo >= mínimo). Opcionales: `target_load_kg` (carga externa >=0), `effort_type` (`rir|rpe`), `target_effort` (RIR 0–5 o RPE 0–10), `rest_seconds` (0–86400) y `notes`. La carga sigue siendo kg canónicos en la API aunque el perfil use lb. Las altas, bajas y reordenaciones actualizan posiciones en transacción. No existen cargas sugeridas ni ajustes automáticos.

### Entrenamiento realizado

POST `/training/sessions` requiere `client_request_id` UUID y acepta `training_day_id`, `started_at` y `notes`. Sin día crea una sesión libre. Con un día propio copia en una sola transacción el nombre del plan/día, cada ejercicio, su taxonomía y toda la prescripción. Además crea tantas filas de serie vacías como series planificadas: los objetivos no se presentan como resultados realizados. Repetir el mismo UUID por usuario devuelve la misma sesión sin duplicarla.

`started_at`, cuando se envía, exige ISO 8601 con zona explícita, desde 1900 y no futuro; se normaliza a UTC tanto en POST como en PATCH. Los UUID de ejercicios/series solo se aceptan al crear y no pueden reasignarse mediante PATCH. El estado editable se vuelve a comprobar bajo bloqueo de sesión antes de escribir, aunque la petición hubiese cargado un estado anterior.

GET `/training/sessions` es paginado, descendente por inicio/ID y admite `status=all|in_progress|completed|cancelled`, `from`, `to`, `page` y `per_page`. Los límites de fecha se interpretan en la zona horaria del perfil. Cada respuesta contiene `workout_exercises` y sus `sets` en orden. GET `/training/sessions/{id}` devuelve el mismo detalle.

| Método | Ruta | Uso |
|---|---|---|
| PATCH | `/training/sessions/{id}` | Edita `started_at` o notas mientras está en curso |
| POST | `/training/sessions/{id}/complete` | Completa explícitamente; exige al menos una serie realizada |
| POST | `/training/sessions/{id}/cancel` | Cancela explícitamente sin borrar lo guardado |
| POST | `/training/sessions/{id}/reopen` | Requiere `reopen_confirmed: true`; vuelve a habilitar edición |
| POST | `/training/sessions/{id}/exercises` | Añade ejercicio propio con `exercise_id` y UUID idempotente |
| PATCH/DELETE | `/training/workout-exercises/{id}` | Cambia el ejercicio/nota o retira ejercicio y series |
| POST | `/training/workout-exercises/{id}/sets` | Añade serie con UUID idempotente y `set_type` |
| PATCH/DELETE | `/training/workout-sets/{id}` | Guarda o retira una serie real |

Una serie admite `set_type` (`warmup|working|drop|failure`), `load_kg` nullable, `repetitions` nullable, un par `effort_type`/`effort_value`, `rest_seconds`, `is_completed` y `notes`. Una serie marcada como realizada exige repeticiones; RIR acepta 0–5 y RPE 0–10. `null` significa desconocido/no registrado y nunca se convierte en cero. `load_kg` sigue representando carga externa canónica; la UI convierte lb según el perfil.

Las sesiones completadas o canceladas están bloqueadas hasta una reapertura confirmada. Modificar o borrar después la rutina o el ejercicio de biblioteca no cambia nombre, músculo, equipo ni prescripción histórica. Todos los recursos anidados se autorizan mediante el propietario de la sesión. La UI confirma completar, cancelar, reabrir y borrar; ninguna navegación finaliza una sesión automáticamente.

### Analítica de entrenamiento

GET `/training/analytics` y GET `/training/records` aceptan `from`, `to` en `YYYY-MM-DD` y `exercise_id` opcional. El ejercicio debe pertenecer al usuario, aunque esté archivado. Los límites del intervalo se interpretan en la zona horaria del perfil. Ambos endpoints son consultas privadas y usan exclusivamente sesiones con `status=completed`.

`/training/analytics` devuelve:

- `summary.completed_sessions` y `completed_working_sets`.
- `known_volume_sets` y `unknown_volume_sets`, para declarar ausencias de carga/repeticiones.
- `total_volume_kg`, que permanece null si ninguna serie tiene volumen calculable; un volumen conocido de cero se conserva como cero.
- `series`, un punto por sesión completada. `volume_kg` es null cuando esa sesión no tiene datos suficientes; el gráfico no conecta esos huecos.

Volumen externo = suma de `load_kg × repetitions` solo para series con `set_type=working`, realizadas y con ambos valores conocidos. Calentamientos, drop sets, series al fallo tipadas por separado, series incompletas y sesiones abiertas/canceladas no forman parte de este agregado. Una carga ausente no se sustituye por el peso corporal.

`/training/records` agrupa los snapshots históricos por ejercicio y devuelve `max_load`, `best_set` por volumen y `estimated_1rm`. Los dos primeros son registros observados; `estimated_1rm.kind` siempre es `estimated`. El 1RM usa Epley, `carga × (1 + repeticiones / 30)`, solo con carga positiva y 1–10 repeticiones. Una serie de 11 o más repeticiones puede ser mejor carga/volumen real, pero no genera una estimación de 1RM. Los empates son deterministas y no crean recomendaciones ni modifican rutinas.

### Alimento y raciones

POST `/nutrition/foods` requiere `name` y acepta `brand`, `energy_kcal`, `protein_g`, `carbohydrates_g`, `fat_g` y `fiber_g`. Marca y nutrientes son opcionales; un campo desconocido se guarda y devuelve como `null`, mientras que cero se conserva. Energía admite 0–10000 con dos decimales; proteína, carbohidratos, grasa y fibra admiten 0–100 g con tres decimales. La combinación nombre+marca es única por propietario sin distinguir mayúsculas.

GET `/nutrition/foods` acepta `q` sobre nombre/marca, `brand` exacta, `data_status=all|complete|incomplete`, `page` y `per_page`. Una ficha es completa cuando los cinco valores nutricionales son conocidos. La respuesta de cada alimento contiene `nutrition_per_100g`, `data_complete`, `energy_comparison` y sus `servings` ordenadas. Nunca incluye `user_id`.

La energía declarada no se sobrescribe. Cuando proteína, carbohidratos, grasa y fibra están presentes, `energy_comparison.estimated_from_macros_kcal` usa `4 × proteína + 4 × carbohidratos + 9 × grasa + 2 × fibra`; `difference_kcal` es declarada menos estimada y `kind` siempre es `estimated`. Si falta una entrada necesaria, ambos cálculos permanecen `null`.

| Método | Ruta | Entrada / efecto |
|---|---|---|
| POST | `/nutrition/foods/{food}/servings` | `name`, `grams`; crea una ración propia |
| PATCH | `/nutrition/food-servings/{id}` | Edita nombre y/o gramos |
| DELETE | `/nutrition/food-servings/{id}` | Elimina la ración |

Los gramos deben ser mayores que cero, hasta 100000 y con un máximo de tres decimales. Cada ración devuelve `nutrition`, calculada en lectura como valor por 100 g × gramos / 100; editar el alimento recalcula todas sus presentaciones sin almacenar totales duplicados. Borrar un alimento requiere confirmación en la UI y elimina sus raciones en cascada, salvo que una comida lo use: en ese caso devuelve 422 hasta que se retire de esas comidas. Alimentos y raciones ajenos devuelven 403; no aparecen en listados. No existe catálogo global, seed nutricional ni consulta a servicios externos.

### Comidas reutilizables

POST `/nutrition/meals` requiere `name` y acepta `notes` nullable de hasta 5000 caracteres. El nombre es único por propietario sin distinguir mayúsculas. GET `/nutrition/meals` es paginado, ordena por nombre y acepta `q`, `page` y `per_page`; la búsqueda cubre nombre y notas. Cada recurso incluye sus `items` por posición y estos campos calculados:

- `nutrition_totals`: energía, proteína, carbohidratos, grasa y fibra de la combinación actual.
- `nutrition_completeness`: booleano por nutriente.
- `data_complete`: verdadero solo cuando hay al menos un ítem y todos sus nutrientes son conocidos.

Si cualquier alimento desconoce un nutriente, el total correspondiente es `null`; los valores conocidos no se presentan como si fueran el total completo. Un cero declarado sí participa en la suma. Los totales se calculan en lectura desde los alimentos actuales, por lo que editar un alimento actualiza la plantilla.

| Método | Ruta | Entrada / efecto |
|---|---|---|
| POST | `/nutrition/meals/{meal}/items` | `food_id`, `grams` y `food_serving_id` nullable; añade al final |
| PATCH | `/nutrition/meal-items/{id}` | Edita alimento, ración y/o gramos |
| DELETE | `/nutrition/meal-items/{id}` | Retira el ítem y compacta posiciones |
| PUT | `/nutrition/meals/{meal}/items/reorder` | `ids`: secuencia completa, propia y sin duplicados |

Los gramos del ítem son el valor efectivo (>0, máximo 100000 y tres decimales). La ración es una referencia opcional para facilitar la entrada: cambiarla después no altera los gramos ya guardados y borrarla pone la referencia a `null` sin romper la comida. Alimento, ración y comida deben pertenecer al mismo usuario; una ración debe pertenecer además al alimento elegido. Las reordenaciones son transaccionales. Estas plantillas no son ingestas históricas; el diario copia sus valores como snapshots al registrar.

### Diario y objetivos nutricionales

POST `/nutrition/targets` requiere `starts_on` y al menos uno de `energy_kcal`, `protein_g`, `carbohydrates_g`, `fat_g` o `fiber_g`; todos los objetivos son opcionales entre sí y cero es un valor válido. `ends_on` es nullable e inclusivo. Los períodos de un usuario no pueden solaparse, incluidos sus extremos. GET acepta `page` y `per_page`; PATCH conserva los campos omitidos y DELETE devuelve 204.

POST `/nutrition/intakes` usa `client_request_id` UUID para hacer idempotente el alta y requiere `source_type`, `consumed_at` ISO 8601 con zona y `meal_type=breakfast|lunch|dinner|snack|other`. Para `source_type=food` requiere `food_id` y `grams`, con `food_serving_id` opcional; para `source_type=meal` requiere `meal_template_id`. `name` y `notes` son opcionales. El alta copia en una transacción el nombre, marca y nutrientes por 100 g vigentes de cada alimento. Modificar o borrar después el alimento, la ración o la plantilla no reescribe la ingesta.

La comprobación del UUID y el alta se serializan por propietario, incluidos reintentos concurrentes. Los objetivos nutricionales verifican solapamientos y estado combinado dentro de la transacción de escritura. Las secuencias anidadas se calculan/reordenan con bloqueo del padre para proteger posiciones ante altas simultáneas. Estos cambios no añaden campos ni modifican snapshots históricos.

GET `/nutrition/intakes` acepta `from`, `to`, `meal_type`, `page` y `per_page`; las fechas son inclusivas en la zona del perfil. PATCH solo edita instante, tipo, nombre o notas, sin volver a generar el snapshot. DELETE elimina la ingesta completa con sus ítems.

| Método | Ruta | Entrada / efecto |
|---|---|---|
| POST | `/nutrition/intakes/{intake}/items` | `food_id`, `grams` y `food_serving_id` nullable; añade un snapshot al final |
| PATCH | `/nutrition/intake-items/{id}` | Cambia únicamente `grams`; conserva nombre y nutrientes capturados |
| DELETE | `/nutrition/intake-items/{id}` | Retira el ítem y compacta posiciones; no permite dejar la ingesta vacía |

Cada ítem devuelve `nutrition_per_100g_snapshot`, `nutrition` escalada por gramos y `data_complete`. GET `/nutrition/daily?date=YYYY-MM-DD` devuelve `date`, `timezone`, `intakes`, `nutrition_totals`, `nutrition_completeness`, `data_complete`, el `target` aplicable y `comparison` por nutriente. Si cualquier ítem desconoce un nutriente, su total y comparación permanecen `null`; un cero conocido se conserva. `difference` es consumido menos objetivo y `percent` es una relación descriptiva, no una recomendación. No se estima gasto, déficit ni ingesta aconsejada.

El resumen diario incluye también `imported_meals`: cada recurso tiene `id`, `consumed_on`, `meal_name`, `meal_type`, `source_type: "myfitnesspal_csv"`, `nutrition` y `notes`. Estos registros son totales por comida, sin ítems ni cantidades ficticias. Los totales diarios suman ingestas y resúmenes importados aplicando la misma regla de completitud. Eliminar un resumen exige propietario autorizado; los ajenos responden 403.

### Importación CSV de MyFitnessPal

Ambas rutas usan sesión, CSRF, `Accept: application/json`, multipart y el límite de subidas por usuario. No requieren ni aceptan contraseñas o tokens de MyFitnessPal.

- `files[]`: de uno a tres archivos `.csv`, UTF-8, hasta 2 MB por archivo y 10000 filas combinadas. Se reconocen cabeceras españolas/inglesas, BOM, coma/punto y coma/tabulador y decimales con punto o coma. Las fechas deben ser `YYYY-MM-DD`, válidas y no futuras.
- La unidad se toma del perfil: `metric` → kg, `imperial` → lb; los pesos se convierten a kg canónicos. No hace falta enviar `weight_unit`. Un campo válido de unidad enviado por clientes antiguos no cambia la preferencia efectiva del usuario.
- POST `/imports/myfitnesspal/preview` valida todo el contenido y devuelve `data.files`, `counts`, `rows`, `total_rows`, `preview_token`, `expires_at`, `timezone` y `weight_unit`, sin persistir registros. Los estados de fila son `new`, `duplicate` y `conflict`, con explicación cuando procede. La UI pagina la revisión en grupos de 50.
- POST `/imports/myfitnesspal/confirm` exige los mismos archivos en el mismo orden, la misma unidad, `preview_token` y `confirmed: true`. El token dura 30 minutos y está autenticado y cifrado por Laravel, ligado al usuario, zona, unidad y hashes de los archivos. Cambiar cualquier entrada exige otra previsualización.
- La confirmación vuelve a comprobar conflictos y escribe únicamente filas nuevas dentro de una transacción, serializada por usuario. Devuelve el informe actualizado y `imported`.

La identidad del peso es su fecha. Si ya hay un peso propio ese día, un valor igual se omite como duplicado y uno distinto como conflicto. La identidad de un resumen es fecha y nombre normalizado de comida; una versión distinta se omite como conflicto. Una ingesta manual del mismo tipo y fecha también impide importar ese resumen para reducir el doble cómputo. No se sustituyen ni borran registros automáticamente. Reintentar la misma confirmación no duplica datos.

Los recursos de `nutrition/daily.imported_meals` devuelven `meal_name` como nombre visible según las preferencias del propietario y `original_meal_name` como nombre del CSV. El nombre original y `source_key` permanecen guardados sin cambios; personalizar la presentación no afecta a la deduplicación. La previsualización conserva el nombre fuente en el contrato y la UI aplica el alias del perfil al mostrarlo.

El CSV de ejercicios se reconoce y se omite explícitamente. Los micronutrientes y medidas distintas del peso no se importan; el contrato cubre energía, proteína, carbohidratos, grasa, fibra y notas. Una fila inválida bloquea todo el lote y devuelve 422 con archivo y número de fila, sin reproducir valores personales en los errores. Los CSV originales solo se procesan en el temporal de la petición y no se conservan como documentos.

### Objetivo

POST requiere `title` (máximo 150), `metric_key` (cualquiera de las métricas registradas anteriores, no `bmi`), `start_value`, `target_value`, `start_date`. Opcionales `target_date` (no anterior al inicio), `status`: `active` (defecto), `paused`, `completed`.

```json
{"title":"Mi objetivo de peso","metric_key":"weight_kg","start_value":80,"target_value":75,"start_date":"2026-01-01","target_date":"2026-06-01"}
```

Respuesta añade `unit` y `progress`: `current_value`, `measured_at`, `percent` sin limitar y `bar_percent` limitado a 0–100. Todos los valores de progreso son null si falta una lectura de la métrica desde el inicio. No cambia automáticamente `status`.

### Documento

POST multipart: `file` obligatorio y `body_measurement_id` opcional, propio. PDF/JPG/JPEG/PNG, hasta `UPLOAD_MAX_KB` (10240), cuota `STORAGE_QUOTA_MB` (500). Devuelve 201 con `id`, nombre visible, MIME real, bytes, hash, fecha, vínculo y `status: review_required`. Nunca devuelve `storage_path`.

PATCH permite modificar `body_measurement_id` o reiniciar `status: review_required`. Para finalizar:

```json
{"body_measurement_id":1,"status":"completed","review_confirmed":true}
```

Es obligatoria una medición propia y la confirmación explícita. La transcripción manual se crea mediante POST `/measurements`, con su fecha real; después se vincula. Los PDF compatibles tienen además el flujo de lectura descrito a continuación. Borrar la medición preserva el documento y reinicia la revisión. DELETE del documento borra archivo y fila.

### Lectura e importación de PDF compatible

POST `/documents/{id}/extraction` exige propiedad, sesión y CSRF. Acepta únicamente un PDF privado con la plantilla española Arboleaf compatible: una imagen de la primera página con proporción aproximada 0,60, resolución mínima de 900×1500 y un máximo de 10 millones de píxeles. Valida tamaño/hash, extrae localmente la imagen, reconoce anclas de plantilla y aplica OCR por regiones. No crea ni modifica mediciones o estados. Tiene un límite específico de tres lecturas por minuto y usuario.

Devuelve `data.document_id`, `template`, `method: "local_ocr"`, `measured_local` sin zona (puede ser null), `timezone` del perfil, `values` canónicos opcionales, `evidence`, `warnings`, `same_day_measurements`, `linked_measurement_id`, `expires_at` y `preview_token`. Cada evidencia tiene `text`, `unit` y `status=review_required|unit_mismatch|inconsistent`. No devuelve el texto OCR completo ni datos identificativos del informe. Las ausencias o ambigüedades quedan null. Los litros de agua no se importan como kg.

POST `/documents/{id}/import` recibe `preview_token`, `review_confirmed: true`, `measured_at` ISO 8601 con zona, al menos una métrica válida de las mediciones y `notes` opcional. Permite corregir el borrador; la validación es la misma que para una medición manual. El token cifrado y autenticado está ligado a propósito, propietario, documento, SHA-256 y zona, y caduca en 30 minutos. Se valida nuevamente la existencia e integridad del archivo.

Cuando el documento ya está vinculado, la previsualización incluye `linked_measurement_values`. `complete_linked: true` permite completar solo las métricas nulas de esa medición, si fecha local y valores no vacíos coinciden. Requiere confirmación explícita y no modifica fecha, valores existentes, procedencia ni notas. La respuesta añade `updated: true` si se completó el registro y mantiene `created: false`. Sin esa confirmación no se completan campos; los conflictos devuelven 422 sin sobrescritura.

La confirmación serializa por propietario, crea una medición con `source_type: "report"` y enlaza el documento como `completed` en la misma transacción. Si ya está vinculado ese documento o una copia con el mismo hash, solo reutiliza la medición si coinciden instante y valores revisados. También puede reutilizar una medición propia ya existente en ese instante con valores compatibles. Un conflicto devuelve 422 sin sobrescritura. Se devuelven `data.measurement`, `document` y `created`, con 201 si se creó la medición o 200 si se reutilizó.

Otros patrones, imágenes sueltas, PDFs dañados/protegidos y fallos de OCR devuelven 422 con una alternativa de transcripción manual. No se importan altura, sexo, edad, clasificaciones clínicas, recomendaciones, objetivos ni análisis segmentarios. Los archivos temporales se eliminan al terminar y el PDF permanece en almacenamiento privado.

## Cuenta y contraseña

`PATCH /me/account` acepta `name` (texto de hasta 100 caracteres) y/o `email` (correo de hasta 254 caracteres). Debe incluir al menos uno. El nombre se recorta y el correo se recorta y normaliza a minúsculas, como en el registro. Si el correo cambia, exige `current_password` correcto; un correo ocupado devuelve 422. Los cambios de nombre y correo de una misma solicitud son atómicos. El cambio de correo elimina los tokens de recuperación de las direcciones implicadas y reinicia `email_verified_at`; no envía mensajes ni lo marca como verificado.

`PATCH /me/password` exige `current_password`, `password` y `password_confirmation`. La nueva contraseña debe coincidir con la confirmación, ser distinta de la actual y cumplir las mismas reglas del registro: mínimo 12 caracteres, letras y números y máximo 72 bytes. Devuelve 422 si la contraseña actual es incorrecta o no se cumplen las reglas.

Ambas rutas requieren sesión activa y CSRF y comparten cinco solicitudes por minuto y usuario, incluidas las fallidas. Solo modifican al propietario de la sesión y devuelven `{ "data": UserResource }`, sin contraseñas ni tokens. Los identificadores y campos de privilegios no son editables. La contraseña se comprueba sobre la cuenta bloqueada dentro de la transacción, evitando validar contra un hash obsoleto.

Cambiar la contraseña revoca las sesiones y accesos recordados anteriores, elimina tokens de recuperación y renueva la sesión actual y el token CSRF. Solo renueva el acceso recordado del dispositivo actual si traía una cookie válida; no lo activa para una sesión que no lo tenía. El cliente debe aceptar las nuevas cookies y leer el token CSRF actualizado antes de otra escritura. Cambiar solo el nombre o correo conserva las sesiones.

[Interfaz y verificación](34-AJUSTES-CUENTA-SEGURIDAD.md).

## Informes personales (Fase 3 · Vertical 1)

`GET /reports/summary` devuelve `data` con el informe del usuario autenticado y activo. Acepta `period=week|month` con `reference_date=YYYY-MM-DD`, o `period=custom` con `from` y `to` inclusivos (máximo 92 días). Las fechas se interpretan en la zona del perfil y no pueden ser futuras. No se permite enviar `user_id` ni `owner_id`; un administrador solo obtiene su informe personal.

La respuesta incluye versión del esquema, período efectivo, preferencias de presentación, cobertura, cuerpo, entrenamiento, nutrición, actividad, días y metodología. Los valores permanecen en unidades canónicas; el consumidor aplica las preferencias incluidas en esa instantánea. Los nutrientes desconocidos conservan `null`; las medias indican sus días completos y no convierten días ausentes en cero. `digest` identifica contenido y preferencias, excluyendo la hora de generación.

`GET /reports/pdf` recibe los mismos filtros y `expected_digest` obligatorio, obtenido de la vista previa. Recalcula el informe y devuelve 409 si ha cambiado; el cliente debe regenerar la vista previa. Devuelve un PDF como adjunto, con nombre `fitos-informe-FROM_TO.pdf`, `Cache-Control: private, no-store` y `X-Content-Type-Options: nosniff`. No crea un documento persistente ni un enlace público.

Ambas rutas comparten un límite de diez solicitudes por minuto y usuario. El período no puede superar 5000 registros relacionados; se rechaza con 422 antes de cargarlo y sin truncar silenciosamente. [Metodología y verificación](33-INFORMES-PERSONALES.md).

## Errores

- 401 sin sesión; 403 recurso ajeno; 404 inexistente/no disponible en consulta de comparación.
- 419 CSRF inválido; 422 entrada inválida; 429 límite de intentos/subidas; 413 petición mayor que el límite HTTP/PHP.
- 422: `{ "message": "...", "errors": { "campo": ["mensaje"] } }`.
- No reutilices automáticamente una escritura fallida: muestra el error y permite una decisión explícita.

## Ejemplo curl local

Usa exclusivamente datos ficticios en este ejemplo. La cookie temporal es sensible; se elimina al terminar. El email debe ser nuevo para cada registro.

```bash
fitos_cookie=$(mktemp)
trap 'rm -f "$fitos_cookie"' EXIT
curl -sS -c "$fitos_cookie" -H 'Origin: http://localhost:3000' \
  http://localhost:8000/sanctum/csrf-cookie
fitos_csrf=$(python3 -c 'import sys,urllib.parse; print(urllib.parse.unquote(next(l.split()[-1] for l in open(sys.argv[1]) if "XSRF-TOKEN" in l)))' "$fitos_cookie")
curl -sS -b "$fitos_cookie" -c "$fitos_cookie" \
  -H 'Origin: http://localhost:3000' -H 'Accept: application/json' \
  -H 'Content-Type: application/json' -H "X-XSRF-TOKEN: $fitos_csrf" \
  -d '{"name":"Prueba local","email":"curl-demo@example.test","password":"SoloPrueba12345","password_confirmation":"SoloPrueba12345"}' \
  http://localhost:8000/api/v1/register
# La sesión rota tras registro/login: recuperar el token de la cookie actualizada.
fitos_csrf=$(python3 -c 'import sys,urllib.parse; print(urllib.parse.unquote(next(l.split()[-1] for l in open(sys.argv[1]) if "XSRF-TOKEN" in l)))' "$fitos_cookie")
curl -sS -b "$fitos_cookie" -H 'Origin: http://localhost:3000' \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -H "X-XSRF-TOKEN: $fitos_csrf" \
  -d '{"measured_at":"2026-01-02T08:00:00+01:00","weight_kg":77.2,"source_type":"manual"}' \
  http://localhost:8000/api/v1/measurements
curl -sS -b "$fitos_cookie" -H 'Origin: http://localhost:3000' \
  -H 'Accept: application/json' http://localhost:8000/api/v1/dashboard
# Subida manual: sustituir la ruta por un archivo de prueba local.
curl -sS -b "$fitos_cookie" -H 'Origin: http://localhost:3000' \
  -H 'Accept: application/json' -H "X-XSRF-TOKEN: $fitos_csrf" \
  -F 'file=@/ruta/a/informe-de-prueba.pdf' http://localhost:8000/api/v1/documents
```
