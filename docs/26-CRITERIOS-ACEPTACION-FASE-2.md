# Criterios de aceptación y auditoría de Fase 2

Ámbito: las ocho verticales aprobadas y las ampliaciones autorizadas de importación/preferencias. Entorno local Docker; no equivale a un despliegue productivo. Evidencias de ejecución y límites en [27-CIERRE-FASE-2.md](27-CIERRE-FASE-2.md).

## Checklist

Estado: **25 de 25 criterios verificados el 2026-11-10**; cierre local superado según las ejecuciones del informe enlazado. Los criterios siguientes se mantienen como base para futuras regresiones.

| Criterio | Evidencia principal |
|---|---|
| Ejercicios propios, filtros, validación y archivo | ExerciseLibraryTest, exercise-library.spec |
| Rutinas, días, ejercicios y secuencias completas | TrainingPlansTest, training-plans.spec |
| Snapshot de rutina y series realizadas | WorkoutSessionsTest, workout-sessions.spec |
| Cierre, cancelación y reapertura explícitos | WorkoutSessionsTest, PhaseTwoAuditTest |
| Volumen y 1RM estimado sin prescribir cargas | TrainingAnalyticsTest, workout-sessions.spec |
| Alimentos y raciones, nulos y ceros reales | FoodLibraryTest, food-library.spec |
| Comidas reutilizables y orden estable | MealTemplateTest, meal-templates.spec |
| Ingestas con snapshot histórico | NutritionDiaryTest, nutrition-diary.spec |
| Objetivos sin solapamiento, incluso escrituras simultáneas | NutritionDiaryTest, phase-two-audit.spec |
| Actividad manual completa: pasos, cardio, sueño | ManualActivityTest, activity.spec |
| Horarios UTC, fecha civil y DST | DateOnlyMeasurementTest, ManualActivityTest, PhaseTwoAuditTest, unitarias de fechas/actividad |
| Unidades métricas/imperiales y formato de fecha | DisplayPreferencesTest, imperial-settings.spec, display-preferences.spec |
| Aislamiento por propietario de recursos y relaciones | Suites Feature de cada vertical y segunda cuenta de phase-two-audit.spec |
| Autenticación, CSRF y respuestas privadas | PhaseOneTest, PhaseTwoAuditTest, phase-one.spec, remember-session.spec |
| Reintentos sin duplicados e identificadores inmutables | WorkoutSessionsTest, NutritionDiaryTest, PhaseTwoAuditTest, peticiones simultáneas del E2E integrado |
| Transacciones y posiciones únicas bajo escrituras paralelas | phase-two-audit.spec: días, alimentos de comida, ejercicios de sesión y series |
| Estado cerrado comprobado sobre datos actuales | PhaseTwoAuditTest: siete mutaciones con modelos cargados antes del cierre |
| Sin consultas adicionales por cada fila anidada | PhaseTwoAuditTest: comparación de consultas con uno y nueve registros padre |
| Importaciones CSV/PDF revisadas, privadas e idempotentes | MyFitnessPalImportTest, DocumentImportTest y sus recorridos Playwright |
| Navegación completa en escritorio y 360 px | phase-two-audit.spec: los trece enlaces, migas únicas y ausencia de desbordamiento horizontal |
| Gráficos con tabla alternativa y huecos para ausencias | training/diary/activity E2E y unitarias de sus cálculos |
| Los 18 criterios de Fase 1 conservados | PhaseOneTest, phase-one.spec y suites relacionadas |
| Migraciones reversibles en ambos motores | verify-migrations.php: trece rollbacks individuales y reaplicación completa |
| Sin credenciales ni originales personales en contextos de build | .gitignore, .dockerignore, configuración y revisión de llamadas externas |
| Instalación y comprobaciones reproducibles | README, API, operaciones, docker-compose.audit.yml y prompt 04 |

El cierre solo puede darse por superado si todas las verificaciones anteriores tienen resultado ejecutado y no quedan fallos funcionales pendientes. La numeración de fases no debe utilizarse para afirmar que TLS, backups, recuperación de contraseña o integración externa existen: su alcance se documenta por separado.

## Procedimiento de repetición

1. Crear el entorno desechable `fitos-audit`, sin publicar puertos ni montar volúmenes de datos de la instalación habitual.
2. Ejecutar backend completo en SQLite y PostgreSQL exclusivo; lint y pruebas frontend.
3. Revertir cada migración y reaplicar el esquema completo solo en la base desechable.
4. Ejecutar Playwright completo en ambos tamaños, conservando los límites de autenticación y las protecciones CSRF.
5. Revisar capturas, errores de navegador, permisos, nulos, fechas, dependencias y consultas de recursos anidados.
6. Registrar recuentos reales, fallos corregidos y limitaciones; retirar el entorno desechable al terminar.
