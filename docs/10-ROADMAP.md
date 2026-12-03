# Roadmap incremental

## Fase 1: base funcional
Auth, perfil, dashboard, composición corporal, objetivos, documentos privados y revisión manual. Criterios: `09-CRITERIOS-ACEPTACION.md`.

## Fase 2: entrenamiento, nutrición y actividad
Biblioteca de ejercicios; planes y días; sesiones reales con snapshot de rutina; series con peso/reps/RIR; volumen y récords; alimentos, comidas, objetivos macro; pasos, cardio y sueño manual. Desarrollar por verticales completas con migraciones, API, UI y tests.

Las Verticales 1–8 y el cierre transversal local se completaron el 2026-11-10. Véanse [13-PLAN-FASE-2.md](13-PLAN-FASE-2.md), [criterios de aceptación](26-CRITERIOS-ACEPTACION-FASE-2.md) y [cierre](27-CIERRE-FASE-2.md).

## Fase 3: informes e inteligencia
PDFs semanales/mensuales; extracción asistida de informes con revisión; motor de reglas deterministas; recomendaciones y registro de intervenciones; proveedor de IA opcional mediante interfaz, sin secretos en cliente.

Iniciada el 11/11/2026 con la primera vertical de informes personales semanales, mensuales y personalizados, vista previa y PDF local. [Plan de Fase 3](32-PLAN-FASE-3.md), [verificación](33-INFORMES-PERSONALES.md) y [prompt de implementación](../prompts/05-INICIAR-FASE-3.md). Las reglas, intervenciones e IA siguen pendientes.

## Fase 4: integraciones y experiencia avanzada
PWA y soporte offline con sincronización segura, integraciones deportivas disponibles, notificaciones opt-in, analítica avanzada y exportación completa.

## Dependencias
No comenzar una fase hasta validar la anterior. Para cada fase crear un prompt de implementación concreto, criterios de aceptación y migraciones compatibles. No crear tablas especulativas sin uso.
