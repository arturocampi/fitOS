# Verificación de Fase 1

Revisión de entrega y auditoría formal: **2026-11-09**. Se ejecutó `prompts/02-REVISAR-FASE-1.md` contra los contenedores y PostgreSQL reales.

**Estado de aquella auditoría: los 18 criterios de aceptación de Fase 1 cumplen tras corregir un hallazgo de privacidad.** Posteriormente se inició Fase 2; su progreso se documenta por separado y la regresión de Fase 1 continúa pasando.

## Matriz de auditoría formal

| # | Criterio | Estado | Evidencia ejecutada o inspeccionada |
|---:|---|---|---|
| 1 | Compose inicia servicios saludables | **Cumple** | `docker compose up -d --build backend`, reinicio completo y `docker compose ps`: 3 `healthy` |
| 2 | Migraciones crean tablas y claves | **Cumple** | PostgreSQL `fitos_test`: rollback de 3 migraciones y reaplicación correcta |
| 3 | Registro, login y logout | **Cumple** | PHPUnit y Playwright real en escritorio/móvil |
| 4 | Aislamiento entre usuarios | **Cumple** | Policies y consultas por relación; PHPUnit y dos segundas cuentas E2E reciben 403/404 |
| 5 | CRUD de mediciones | **Cumple** | `PhaseOneTest` y flujo E2E con registros persistidos |
| 6 | Validación de campos, unidades, fechas y opcionales | **Cumple** | Form Requests, datasets inválidos, nulos y pruebas de zona horaria |
| 7 | Última medición y variaciones | **Cumple** | PHPUnit valida B−A; E2E y capturas muestran valores reales |
| 8 | Gráfico real y filtros | **Cumple** | ECharts consume la API; filtros Todo/7 días comprobados por Playwright |
| 9 | Comparador con fechas, nulos y pp | **Cumple** | Tests de servicio/API y E2E comprueban `-2 pp` |
| 10 | Objetivos cuantitativos | **Cumple** | CRUD, progreso creciente/decreciente, división por cero y sobrecumplimiento probados |
| 11 | Subida privada PDF/JPG/PNG | **Cumple** | MIME real, extensión, tamaño, cuota y tres formatos probados |
| 12 | Descarga exclusiva del propietario | **Cumple** | Descarga propia byte a byte y ajena 403; rutas genéricas `/storage` eliminadas |
| 13 | Vínculo y revisión manual | **Cumple** | Flujo E2E transcribe, vincula y exige confirmación; sin OCR |
| 14 | Estados de carga, vacío y error | **Cumple** | Componentes inspeccionados y recuperación de error de red ejecutada en E2E |
| 15 | Móvil y escritorio | **Cumple** | Playwright 1280 px y 360×800; capturas revisadas y sin overflow horizontal |
| 16 | Tests relevantes | **Cumple** | Backend 27/172 en SQLite y PostgreSQL; frontend 5; E2E 2; lint, tipos y build pasan |
| 17 | README reproducible y honesto | **Cumple** | Instalación, pruebas, límites y operaciones contrastados con comandos reales |
| 18 | Sin claves, datos privados o subidas en Git | **Cumple** | No existe repositorio Git; `.gitignore` cubre entornos, privados y artefactos; escaneo sin secretos literales |

## Resultados ejecutados

| Comprobación | Resultado | Evidencia |
|---|---|---|
| Backend, SQLite en memoria | **27 tests, 172 aserciones, pasan** | En el contenedor con `APP_ENV=testing`, SQLite, sesión y caché en memoria |
| Backend, PostgreSQL 16 | **27 tests, 172 aserciones, pasan** | En el contenedor contra la base exclusiva `fitos_test` |
| Pint, preset PSR-12 | **Pasa** | `cd backend && composer lint` |
| Migraciones PostgreSQL | **Rollback de las 3 migraciones y reaplicación correctos** | En la base exclusiva `fitos_test`: `php artisan migrate:rollback --step=3`, seguido de `php artisan migrate` |
| ESLint | **Pasa** | `cd frontend && npm run lint` |
| TypeScript estricto | **Pasa** | `cd frontend && npm run typecheck` |
| Vitest | **5 tests, pasan** | `cd frontend && npm test` |
| Build Nuxt/Nitro | **Pasa** | `cd frontend && npm run build` |
| Playwright, Chromium | **2 recorridos, pasan** | `cd frontend && npm run test:e2e`; escritorio y viewport móvil de 360 × 800 |
| Configuración Compose | **Válida** | Docker Compose v5.7.0: `docker compose config --quiet` |
| Construcción y arranque Compose | **Pasa** | `docker compose up --build -d`; PostgreSQL, backend y frontend quedaron `healthy` |
| Reinicio y volúmenes | **Pasa** | `docker compose restart`; los tres servicios recuperaron estado `healthy`, ambos endpoints respondieron 200 y los recuentos de las cuatro tablas permanecieron iguales |
| Backend dentro de Docker | **27 tests, 172 aserciones, pasan** | Entorno `testing`, SQLite en memoria y caché de resultados desactivada; no toca PostgreSQL de la aplicación |
| Rutas de almacenamiento privado | **Pasa** | `route:list --path=storage` no encuentra rutas; `GET /storage/...` responde 404 |
| Exclusión de secretos y artefactos | **Verificada** | Auditoría con un directorio Git temporal, sin inicializar el proyecto: `.env`, archivos privados, logs, dependencias y resultados E2E quedan excluidos; sin claves privadas en archivos entregables |

Se revisaron capturas reales de dashboard en escritorio y móvil. En móvil todas las opciones de navegación son visibles, no hay desbordamiento horizontal de la página y los gráficos tienen una tabla de datos alternativa. Esto no constituye una auditoría completa WCAG.

## Cobertura

Backend: registro/login/logout, límites de intentos, perfil, CRUD de mediciones y objetivos, filtros temporales, datos opcionales, tipos malformados, contraseñas débiles o excesivas, nulos, IMC, estimaciones sin sobreescribir valores registrados, división por cero, puntos porcentuales, metas ascendentes/descendentes y sobrecumplimiento. Se verifica el cambio de métrica de un objetivo contra sus valores existentes.

Permisos: acceso anónimo denegado, lectura/edición/borrado entre dos propietarios, descarga ajena, comparación ajena, vínculos cruzados y asignación de propietario desde el servidor. Archivos: PDF, PNG y JPEG, archivo con contenido HTML y extensión PDF rechazado, extensión no permitida, tamaño, cuota, revisión confirmada, desvinculación al borrar la medición y borrado físico del documento.

Frontend: tarjetas con estimaciones y ausencias, formulario que conserva nulos, errores accesibles, conversión desde la zona del perfil y hora inexistente por cambio de horario. E2E usa API y PostgreSQL reales, crea una cuenta, configura altura, registra dos mediciones, comprueba comparación, gráfico y filtros, crea objetivo, sube informe, transcribe una medición, confirma el vínculo, descarga y compara sus bytes, cierra sesión y vuelve a entrar verificando persistencia. Una segunda cuenta recibe 403 al descargar el documento ajeno. También verifica cookies HttpOnly, rechazo CSRF (419), navegación inicial por teclado y ausencia de solicitudes a servicios externos. Para comprobar la recuperación de un error de red se interrumpe una petición desde Playwright; el reintento posterior usa la API real.

## Entorno de ejecución utilizado

La primera verificación se realizó sin daemon Docker disponible. No se modificaron los paquetes del sistema ni se usó sudo: se extrajeron herramientas en `/tmp/fitos-tools/` y se inició una instancia PostgreSQL aislada en el puerto **55432**. El 2026-11-09 se habilitó Docker Engine en WSL2 y se completó la validación de contenedores:

- PHP **8.3.6**, Composer **2.11.1**.
- PostgreSQL **16.2**.
- Node **22.23.4**.
- Laravel **13.40.0**, Sanctum **4.3.3**, Nuxt **3.21.11**, Nuxt UI **2.22.3**.
- Docker Engine **29.9.3** y Docker Compose **5.7.0**; imagen PostgreSQL 16 Bookworm.

Los paquetes extraídos son herramientas de prueba; no se distribuyen dentro de la aplicación ni se recomiendan como versiones de producción. Para reproducir en una instalación normal usar las instrucciones del README con versiones actualizadas compatibles.

Los comandos nativos se ejecutaron añadiendo `/tmp/fitos-tools/bin` y `/tmp/fitos-tools/node/bin` al PATH. Chromium necesitó `LD_LIBRARY_PATH=/tmp/fitos-tools/root/usr/lib/x86_64-linux-gnu`. El servidor PHP temporal se lanzó con `php artisan serve --host=127.0.0.1 --port=8000 --no-reload` para conservar la configuración de ese runtime local. Ninguna de estas rutas temporales está codificada en la aplicación, Dockerfiles o scripts de producto.

Al cerrar la verificación se detuvieron los servidores temporales de frontend, backend y PostgreSQL. Se conservaron los archivos y las bases de datos; no se borraron registros.

Las suites generan exclusivamente datos ficticios de prueba. No hay seed de producción. Las cuentas E2E y sus documentos quedan en la base local de desarrollo utilizada, nunca en archivos versionables; sus emails tienen el prefijo `e2e-` o `second-e2e-` y dominio `example.test`. No se borran datos del usuario. Las capturas del último recorrido están en `frontend/test-results/` (ignorado).

## Cierre y siguiente acción

Durante la prueba de reinicio simultáneo, el backend intentó migrar antes de que PostgreSQL aceptara conexiones y terminó. Se corrigió `backend/docker/start.sh` con hasta 30 intentos separados por dos segundos. Tras reconstruir la imagen, el log confirmó un reintento, la migración quedó sin cambios pendientes y el servidor arrancó. Los reinicios posteriores dejaron los tres servicios saludables.

Los volúmenes `fitos_postgres_data` y `fitos_private_documents` están montados. La auditoría creó únicamente datos ficticios E2E; antes y después del último reinicio los recuentos permanecieron en 5 usuarios, 6 mediciones, 2 objetivos y 2 documentos. Los endpoints `http://localhost:3000/login` y `http://localhost:8000/up` respondieron 200.

La auditoría formal `prompts/02-REVISAR-FASE-1.md` está completada. Detectó y corrigió un canal genérico innecesario de almacenamiento: `config/filesystems.php` ya no registra `GET/PUT /storage/{path}`, y una prueba de regresión lo verifica. Después se ejecutó `prompts/03-PREPARAR-FASE-2.md` y se implementó la Vertical 1; véase [14-VERIFICACION-VERTICAL-1-FASE-2.md](14-VERIFICACION-VERTICAL-1-FASE-2.md).
