# Orden de ejecución para Codex: implementar FitOS Fase 1

Lee primero `AGENTS.md`, `README.md` y todos los documentos de `docs/`. Inspecciona el repositorio actual y conserva cualquier trabajo existente.

**Objetivo:** implementar completamente la Fase 1 descrita en `docs/01-PRODUCTO-Y-ALCANCE.md` y validada en `docs/09-CRITERIOS-ACEPTACION.md`. No desarrollar todavía entrenamiento, nutrición, IA ni OCR automático.

## Secuencia
1. Presenta un plan de trabajo breve con estructura, dependencias y riesgos.
2. Inicializa o adapta `backend/` Laravel, `frontend/` Nuxt y Docker Compose con PostgreSQL.
3. Implementa auth Sanctum, perfil y autorización por propietario.
4. Implementa migraciones, modelos, validación, servicios y API de mediciones.
5. Implementa dashboard, gráficos, comparador y objetivos.
6. Implementa subida/descarga privada de documentos y revisión manual de InBody.
7. Construye interfaz responsive con estados vacíos, carga y error.
8. Añade tests backend, frontend y E2E de flujos principales.
9. Ejecuta pruebas, lint, build y corrige errores.
10. Actualiza README y `docs/DECISIONES.md` con decisiones reales y limitaciones.

## Restricciones
No usar servicios de pago ni claves externas. No simular extracción automática. No sembrar datos personales reales. No dar por terminada una tarea sin comprobarla. Si una parte requiere decisión importante, elige la opción simple y explícala.

## Respuesta final esperada
Resumen de funcionalidades realmente implementadas, estructura, comandos para levantar y probar, resultados de tests, checklist de aceptación y pendientes reales.
