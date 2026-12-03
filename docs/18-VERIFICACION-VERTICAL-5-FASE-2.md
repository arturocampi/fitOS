# Verificación de la Vertical 5 de Fase 2

Fecha: 2026-11-09. Estado: **completada y verificada**.

## Alcance entregado

- Migración reversible para `foods` y `food_servings`, con BIGINT, claves foráneas, índices y cascadas deliberadas.
- CRUD paginado y privado de alimentos bajo `/api/v1/nutrition/foods`, con búsqueda por nombre/marca y filtro de ficha completa/incompleta.
- Raciones anidadas con nombre y gramos positivos; alta, edición y borrado autorizados por propietario.
- Valores opcionales por 100 g. `null` representa desconocido y cero se conserva como valor explícito.
- Cálculo de nutrientes por ración en lectura, por lo que editar un alimento recalcula todas sus raciones.
- Energía declarada conservada y comparación separada con la estimación `4P + 4C + 9G + 2F`, siempre identificada como estimación.
- Página `/nutrition/foods` responsive con formularios explícitos, filtros, estados vacío/carga/error, detalle nutricional y gestión de raciones.
- Navegación reorganizada por General, Entrenamiento, Nutrición y Sistema para evitar una lista móvil horizontal saturada.
- Sin catálogo global, datos precargados, objetivos nutricionales, diario, recomendaciones ni servicios externos.

## Seguridad y contratos

- Policies de alimento y ración, Form Requests y consultas iniciadas desde la relación del usuario.
- Un segundo usuario no puede listar, leer, editar, borrar ni añadir raciones a recursos ajenos; las rutas ligadas responden 403.
- `user_id` se asigna en servidor y no se acepta desde el cliente.
- Nombre+marca de alimento y nombre de ración se comprueban sin distinguir mayúsculas dentro de su propietario.
- Límites: energía 0–10000 con dos decimales; nutrientes 0–100 g y gramos de ración >0 hasta 100000, ambos con tres decimales.

## Resultados ejecutados

| Comprobación | Resultado |
|---|---|
| Tests específicos de alimentos en SQLite | **5 pruebas, 82 aserciones** |
| Suite backend completa en SQLite | **46 pruebas, 440 aserciones** |
| Suite backend completa en PostgreSQL 16 (`fitos_test`) | **46 pruebas, 440 aserciones** |
| Rollback y reaplicación de migración Vertical 5 en PostgreSQL | **Pasa** |
| Laravel Pint PSR-12 | **142 archivos, pasa** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa** |
| Vitest | **8 pruebas, pasa** |
| Build Nuxt/Nitro | **Pasa**; aviso no bloqueante del chunk ECharts de 500,13 kB |
| Playwright completo, escritorio y 360 px | **14 pruebas, pasa** |
| Rutas nutricionales | **8 rutas autenticadas** |
| Docker Compose | **migración aplicada; servicios reconstruidos y saludables** |

La base PostgreSQL exclusiva `fitos_test` se eliminó tras las comprobaciones. El E2E usa cuentas ficticias únicas y la API/PostgreSQL reales; comprueba alta, energía estimada, ración decimal, recálculo tras editar, búsqueda y ausencia de desbordamiento horizontal.

## Límites y siguiente paso

La biblioteca no representa todavía comidas ni ingestas históricas. Borrar un alimento elimina sus raciones; cuando una comida lo referencie, el dominio deberá impedir el borrado o exigir retirar las referencias antes. La Vertical 6 añadirá comidas reutilizables que combinan alimentos propios y declaran nutrientes incompletos sin convertir ausencias en cero.
