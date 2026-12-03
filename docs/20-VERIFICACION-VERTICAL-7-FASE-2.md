# Verificación de la Vertical 7 de Fase 2

Fecha: 2026-11-10. Estado: **completada y verificada**.

## Alcance entregado

- Migración reversible para objetivos nutricionales, ingestas e ítems históricos, con claves foráneas opcionales y borrado en cascada solo dentro del diario propio.
- CRUD privado y paginado de objetivos con períodos inclusivos no solapados y energía, proteína, carbohidratos, grasa y fibra opcionales.
- Alta idempotente de ingestas desde un alimento/ración o una comida reutilizable; la operación copia nombre, marca, gramos y nutrientes vigentes en una transacción.
- Edición de metadatos y gramos del diario sin reescribir el snapshot; alta y retirada de ítems con al menos uno obligatorio por ingesta.
- Consulta diaria en la zona horaria del perfil, con límites correctos durante cambios de horario, totales, completitud y comparación descriptiva con el objetivo aplicable.
- Página responsive `/nutrition` con selector de día, objetivos, registro desde las bibliotecas, ingestas agrupadas y confirmaciones de edición/borrado.
- Estados vacío, carga y error; datos incompletos visibles como desconocidos. No se estima gasto, déficit ni se ofrecen recomendaciones alimentarias.

## Seguridad y contratos

- Policies para objetivo, ingesta e ítem; Form Requests, API Resources y Services para reglas de dominio y escrituras transaccionales.
- Listados iniciados desde las relaciones del usuario y autorización de propietario en cada ruta ligada. Objetivos, ingestas, alimentos, raciones y comidas ajenos no se pueden vincular ni consultar.
- `client_request_id` es único por usuario: repetir una petición devuelve la ingesta existente y no duplica ítems.
- Las referencias al alimento y a la comida usan `nullOnDelete`; el snapshot conserva el registro histórico tras editar o borrar su fuente.
- `null` conserva el significado de dato desconocido y cero se trata como valor conocido. Si falta un nutriente en cualquier ítem, el agregado correspondiente no fabrica una suma completa.
- Las fechas de calendario de objetivos son inclusivas. Los instantes de ingesta exigen ISO 8601 con zona y se normalizan a UTC.

## Resultados ejecutados

| Comprobación | Resultado |
|---|---|
| Tests específicos del diario en SQLite | **8 pruebas, 114 aserciones** |
| Suite backend completa en SQLite | **61 pruebas, 637 aserciones** |
| Suite backend completa en PostgreSQL 16 (`fitos_test`) | **61 pruebas, 637 aserciones** |
| Rollback y reaplicación de migración Vertical 7 en PostgreSQL | **Pasa** |
| Laravel Pint PSR-12 | **184 archivos, pasa** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa** |
| Vitest | **12 pruebas, pasa** |
| Build Nuxt/Nitro | **Pasa**; aviso no bloqueante del chunk ECharts de 500,13 kB |
| Playwright completo, escritorio y 360 px | **18 pruebas, pasa** |
| Rutas de nutrición | **31 rutas autenticadas** |
| Docker Compose | **migración aplicada; tres servicios saludables** |

La base PostgreSQL exclusiva `fitos_test` se eliminó tras comprobar el rollback. El E2E usa API y PostgreSQL reales: crea un alimento completo y un objetivo, registra una ingesta, comprueba el total y la comparación, modifica el alimento fuente para verificar la inmutabilidad histórica, confirma un cambio de gramos y valida el diseño sin desbordamiento horizontal.

## Límites y siguiente paso

El diario registra únicamente ingesta declarada por el usuario. No calcula necesidades, gasto, déficit, adherencia ni recomendaciones, y no importa datos externos. La Vertical 8 añadirá actividad manual —pasos, cardio y sueño— sin simular sincronizaciones con wearables.
