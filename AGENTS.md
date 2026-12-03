# Instrucciones permanentes para Codex: FitOS

## Misión
Construir FitOS de manera incremental, como producto funcional, no como maqueta. Leer `README.md` y `docs/` antes de modificar código. **La tarea inicial es exclusivamente Fase 1**.

## Reglas obligatorias
- Inspeccionar el repositorio antes de actuar; no sobrescribir trabajo existente.
- Proponer un plan breve, implementar por incrementos verificables y resumir cambios, pruebas y bloqueos.
- No declarar como implementado algo que sea un placeholder, mock o integración simulada.
- No usar datos ficticios en producción; seeders de demo solo en desarrollo y claramente identificados.
- Backend: Laravel, PHP >=8.3, PostgreSQL, Form Requests, API Resources, Policies, Services, migraciones, factories, tests; PSR-12 y Pint.
- Frontend: Nuxt 3, Vue 3, TypeScript estricto, Tailwind, Nuxt UI, ECharts, componentes reutilizables; evitar lógica de negocio en componentes.
- No introducir servicios de pago ni integraciones externas sin autorización.
- Nunca exponer claves ni archivos privados; validar permisos de acceso en backend para cada recurso.
- Mantener migraciones reversibles y contratos API coherentes; registrar cambios importantes en documentación.
- Priorizar accesibilidad, responsive, estados vacíos, carga y error; fechas en ISO 8601 y zona horaria configurable.
- Las mediciones de bioimpedancia son estimaciones: no diagnosticar ni deducir cambios musculares de una sola lectura.
- No modificar recomendaciones, objetivos o datos del usuario sin confirmación explícita.
- Evitar sobreingeniería, dependencias innecesarias y automatizaciones no solicitadas.

## Flujo por tarea
1. Leer documentación relevante y código existente.
2. Definir alcance y lista de archivos a modificar.
3. Implementar con tests y migraciones si procede.
4. Ejecutar pruebas, lint, build y revisión de permisos.
5. Informar: qué funciona, qué no, comandos utilizados y siguientes pasos.

## Organización sugerida
`backend/` Laravel; `frontend/` Nuxt; `docs/` especificaciones; `prompts/` órdenes de ejecución; `docker-compose.yml` en raíz. No imponer esta estructura si el repositorio ya tiene una solución válida.
