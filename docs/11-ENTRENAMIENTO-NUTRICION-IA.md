# Reglas de dominio para fases posteriores

## Entrenamiento
Diferenciar `training_plans`, `training_days`, `planned_exercises` de `workout_sessions`, `workout_exercises`, `workout_sets`. Las sesiones guardan snapshot para preservar historial. Ejercicio con grupo principal, secundarios, equipo y zona (banco, polea, máquina, rack, mancuernas, peso corporal). Permitir ordenar por zona sin romper prioridades: pecho antes de tríceps; espalda antes de bíceps. Peso, repeticiones, RIR/RPE y descanso configurables. 1RM solo estimado, no real. No aumentar cargas automáticamente.

## Nutrición
Alimentos por 100 g y raciones; comidas reutilizables; calorías, proteínas, carbohidratos, grasas y fibra. Guardar snapshot nutricional del alimento consumido para preservar históricos si cambia la ficha. Objetivos por fase y fecha. Evitar confundir ingesta registrada con gasto estimado.

## Actividad
Pasos, cardio, distancia, pulso y sueño con fuente y fecha. No inventar sincronización con wearables. Importaciones externas sujetas a disponibilidad y permisos reales.

## Coach
Primero reglas deterministas auditables con fuentes y umbrales configurables; después IA opcional. Recomendaciones `mantener`, `revisar`, `modificar`, `siguiente paso`; estados pendiente/aceptada/rechazada/completada. Cada intervención guarda fecha, métrica de referencia, ventana de revisión y resultado. Diferenciar correlación de causalidad. Sin diagnóstico médico. La IA no escribe cambios sin aprobación.

## Informes
Mostrar tamaño de muestra, fechas, ausencias de datos y metodología de cálculo. Exportar PDF cuando esté implementado, sin cifras inventadas.
