# Arquitectura y decisiones

## Estructura
- `backend/`: Laravel API REST, PostgreSQL, Sanctum, validación, policies, servicios.
- `frontend/`: Nuxt 3 SSR o SPA según simplicidad de despliegue; usar cliente API tipado.
- `docker-compose.yml`: backend, frontend, PostgreSQL y servicios auxiliares estrictamente necesarios.
- `docs/`: especificaciones y decisiones; `prompts/`: órdenes de trabajo.

## Autenticación
Preferir Sanctum con cookies seguras para frontend propio y despliegue bajo mismo dominio o subdominios compatibles. Configurar CORS, dominios stateful y CSRF correctamente; no guardar tokens persistentes en localStorage. Documentar configuración local.

## Backend
Controladores finos, Form Requests para entrada, Policies por propietario, Resources para salida, Services para reglas de dominio. Inyectar dependencias. Paginación y orden estable en listados. Transacciones para operaciones compuestas. Usar colas solo cuando sean necesarias.

## Frontend
Separar `pages`, `components`, `composables`, `services`, `types`. Centralizar llamadas HTTP y gestión de errores. Usar ECharts con importaciones selectivas; componentes accesibles. Estado global solo cuando sea necesario.

## Base de datos
UUID o BIGINT como claves primarias, elegir una opción consistente. `numeric/decimal` para métricas. Timestamps UTC en almacenamiento, representación según zona horaria del perfil. `measurement_date` como fecha local de la medición y timestamp de captura si existe.

## Configuración
`.env.example` completo sin secretos. Contenedores con volúmenes persistentes. Healthchecks. No comprometer `.env`, datos privados ni volúmenes.

## Decisiones pendientes
Codex debe dejar constancia en `docs/DECISIONES.md` de elección de versión, esquema de auth, almacenamiento y despliegue. Comprobar compatibilidad real de dependencias antes de instalar.
