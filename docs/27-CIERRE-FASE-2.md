# Cierre transversal de Fase 2

Fecha: 2026-11-10. Alcance: instalación local Docker, ocho verticales, importaciones autorizadas y preferencias. Checklist: [26-CRITERIOS-ACEPTACION-FASE-2.md](26-CRITERIOS-ACEPTACION-FASE-2.md). Prompt repetible: [04-REVISAR-FASE-2.md](../prompts/04-REVISAR-FASE-2.md).

Estado: **cierre transversal superado**. Los 25 criterios de Fase 2 y la regresión de Fase 1 están verificados en el entorno local descrito, sin bloqueos funcionales pendientes.

## Entorno de verificación

El repositorio está en `/home/dev/src/fitOS`, tras haberse trasladado desde su ubicación anterior. Se conservan los archivos existentes y no hay metadatos Git en el directorio recibido.

`docker-compose.audit.yml`, proyecto `fitos-audit`, crea PostgreSQL y documentos temporales en tmpfs, sin publicar puertos ni usar los volúmenes habituales. Frontend y navegador comparten la red del backend para usar las URLs normales `localhost:3000` y `localhost:8000`. Se conservan Sanctum, CSRF, Policies, respuestas privadas y límites de autenticación. El backend de auditoría usa cuatro workers PHP, con `--no-reload`, para que las peticiones paralelas no se reduzcan a una cola de un servidor único.

Las cuentas, rutinas, alimentos y PDF de prueba son sintéticos. PostgreSQL de PHPUnit utiliza otra base exclusiva, `fitos_phase2_audit`, dentro del mismo entorno desechable. Los CSV y el PDF personales no son fixtures ni se incorporan a las imágenes. Se amplía `.gitignore` para cubrir futuras importaciones privadas en la raíz.

## Correcciones verificadas

1. **Horarios de entrenamientos:** creación y edición normalizan explícitamente a UTC los instantes con desfase. El contrato exige ISO 8601 con zona y fechas desde 1900. Los instantes históricos almacenados se conservan: no se intenta adivinar el desfase original.
2. **Entrenamientos cerrados:** el estado se bloquea y relee dentro de la transacción de modificación. Un objeto cargado antes de completar/cancelar la sesión no permite añadir, editar o borrar sus ejercicios/series después del cierre. Se prueban siete mutaciones con modelos desactualizados.
3. **Identificadores de reintento:** los UUID de ejercicios y series reales no se pueden reasignar mediante PATCH.
4. **Diario nutricional:** el propietario se bloquea antes de comprobar el UUID y crear la ingesta. Peticiones simultáneas con el mismo identificador devuelven la misma ingesta y el mismo snapshot. El control que impide eliminar el último alimento se ejecuta bajo bloqueo del padre.
5. **Objetivos nutricionales:** comprobación de solapamiento y escritura dentro de una transacción por usuario; PATCH valida el estado vigente combinado, no un modelo anterior.
6. **Orden de recursos anidados:** altas, borrados y reordenaciones bloquean su padre antes de calcular o compactar posiciones. Cubre días/ejercicios planificados, alimentos de comidas y ejercicios/series de sesión. El E2E envía altas paralelas y exige respuestas correctas, con las claves únicas de posición activas.
7. **Breadcrumb:** solo la pantalla actual lleva `aria-current="page"`; el enlace FitOS no crea un segundo indicador al visitar Resumen.

No se añaden dependencias, integraciones, recomendaciones ni migraciones funcionales nuevas para estas correcciones.

## Resultados

| Verificación | Resultado |
|---|---|
| Backend SQLite | 127 pruebas, 1102 aserciones, correcto |
| Backend PostgreSQL 16 | 127 pruebas, 1102 aserciones, correcto |
| Reversibilidad SQLite/PostgreSQL | 13 rollbacks individuales por motor y reaplicación completa, correcto |
| Pint PSR-12 | 236 archivos, correcto |
| ESLint / TypeScript estricto | Correcto |
| Vitest | 24 pruebas, correcto |
| Playwright escritorio | 15 pruebas completas, correcto |
| Playwright móvil 360 px | 15 pruebas completas, correcto |
| Build Nuxt e imágenes Docker | Correcto |

La nueva suite backend `PhaseTwoAuditTest` cubre UTC explícito, UUID inmutables, estados cerrados con modelos antiguos, validación sobre estado vigente y consultas N+1. Para listados de planes, comidas, ingestas y ambas analíticas de entrenamiento, se comparan las consultas con uno y nueve registros padre; el número permanece acotado, sin una consulta adicional por cada fila.

La suite integrada `phase-two-audit.spec.ts` utiliza la API real con CSRF, hace altas simultáneas de recursos anidados, repite cinco altas de una misma ingesta y crea dos objetivos solapados en paralelo. Espera una sola ingesta y un único objetivo aceptado. Recorre los trece enlaces de navegación, comprueba migas y ausencia de desbordamiento horizontal, revisa el diario en pantalla y verifica que una segunda cuenta no puede listar ni consultar los recursos de la primera. Registra errores del navegador y peticiones a dominios externos.

El resto de Playwright cubre todas las verticales, los 18 criterios de Fase 1, sesión persistente, CSRF, documentos privados, CSV/PDF, gráficos, filtros, nulos/ceros, preferencias y unidades imperiales. Los recuentos reflejan ejecuciones de esta auditoría, no resultados heredados.

Resultado de navegador: **30 de 30 casos completos**, 15 por proyecto, con cuatro workers PHP. Se revisaron las capturas del diario móvil y de actividad en escritorio, con sus estados, datos, formatos y tablas. Se mantienen los límites de carga y accesibilidad indicados al final de este documento.

Entrega aplicada: backend y frontend habituales reconstruidos y los tres servicios saludables. Los recuentos de usuarios, mediciones, documentos, sesiones de entrenamiento, ingestas y pasos coinciden antes y después de actualizar. Se retiraron los contenedores y la red de `fitos-audit`; sus datos temporales desaparecieron. Se conservan las capturas/trazas sintéticas y los archivos fuente de verificación. No quedan bloqueos de este cierre.

## Comandos reproducibles

Desde la raíz del repositorio, con `.env` privado ya configurado:

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml up -d --build
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml exec -T db createdb -U fitos fitos_phase2_audit
```

SQLite y PostgreSQL de pruebas, sin tocar la base habitual:

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml run --rm --no-deps --user 1000:1000 \
  -v "$PWD/backend:/app" -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: \
  -e SESSION_DRIVER=array -e CACHE_STORE=array backend php vendor/bin/phpunit
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml run --rm --no-deps --user 1000:1000 \
  -v "$PWD/backend:/app" -e APP_ENV=testing -e DB_CONNECTION=pgsql -e DB_PORT=5432 -e DB_DATABASE=fitos_phase2_audit \
  -e SESSION_DRIVER=array -e CACHE_STORE=array backend php vendor/bin/phpunit
```

Con los mismos argumentos de base de datos de cada comando anterior, sustituir el comando PHP final por `php tests/Support/verify-migrations.php`. La guardia del script exige entorno testing y SQLite en memoria o la base PostgreSQL exclusiva `fitos_phase2_audit`; rechaza la base normal. No debe ejecutarse sobre datos que se quieran conservar.

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml run --rm --no-deps --user 1000:1000 \
  -v "$PWD/backend:/app" backend php vendor/bin/pint --test
docker run --rm -v "$PWD/frontend:/app" -w /app node:22-bookworm-slim \
  sh -c 'npm run lint && npm run typecheck && npm test'
docker run --rm --network container:fitos-audit-backend-1 -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble npx playwright test --project=desktop --output=test-results/final-desktop
docker run --rm --network container:fitos-audit-backend-1 -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble npx playwright test --project=mobile --output=test-results/final-mobile
```

Los dos proyectos de navegador se ejecutan por separado, dejando expirar la ventana de un minuto entre lotes si fuera necesario. No se relajan los límites de autenticación para obtener resultados verdes. Las trazas de fallo y capturas quedan en `frontend/test-results`, ignorado por Git.

Tras las verificaciones, actualizar la instalación habitual y retirar únicamente el entorno de auditoría:

```bash
docker compose up -d --build backend frontend
docker compose ps
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down
```

## Límites y siguiente fase

El cierre valida el producto local y los flujos actuales. La comparación de consultas no es una prueba de carga con históricos masivos; las series completas pueden necesitar agregación cuando aumente el volumen. La revisión de teclado, semántica y viewport no es una certificación WCAG.

La lectura PDF sigue limitada a la plantilla Arboleaf documentada. CSV contiene resúmenes, no alimentos individuales. El sueño superpuesto se suma como registro y exige revisión del usuario. No se incorporan integraciones automáticas ni OCR genérico.

Producción requiere un trabajo separado de servidor, HTTPS, backups/restauración, recuperación de contraseña y operación. El siguiente alcance de producto es preparar Fase 3 sobre la base ya validada, sin dar por aprobadas nuevas recomendaciones o servicios externos.
