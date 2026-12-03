# Verificación de Fase 2 · Vertical 1

Fecha: **2026-11-09**. Estado histórico: **implementada y verificada**. La Vertical 2 se completó después y refinó el contrato de ejercicios.

## Alcance entregado

- Login con `remember` booleano y cookie persistente de recuerdo de Laravel.
- Check “Mantener la sesión iniciada” visible solo al iniciar sesión.
- Check “Mostrar contraseña” que controla contraseña y confirmación de registro.
- Biblioteca privada de ejercicios. Al cerrar la Vertical 2 se retiraron zona y músculos secundarios por decisión explícita de producto; la verificación actual está en `15-VERIFICACION-VERTICAL-2-FASE-2.md`.
- CRUD API, búsqueda, filtros, paginación, archivo/reactivación, eliminación confirmada y UI responsive.
- Sin catálogo global, seeds de ejercicios, planes, sesiones, cargas sugeridas ni integraciones externas.

## Criterios de aceptación

| Criterio | Estado | Evidencia |
|---|---|---|
| Migración aditiva y reversible | **Cumple** | `create_exercises_table` aplicada en la base local; rollback y reaplicación en `fitos_test` |
| CRUD y persistencia | **Cumple** | Feature test y Playwright contra PostgreSQL real |
| Biblioteca privada | **Cumple** | Policy, relación del usuario, listados acotados y pruebas cruzadas 403 |
| Validación de taxonomías | **Cumple** | Form Request, dominio tipado y respuestas 422 |
| Filtros y paginación | **Cumple** | Tests de texto sin distinguir mayúsculas, músculo, equipo y estado; zona fue retirada después |
| Archivo/reactivación | **Cumple** | API y flujo E2E con confirmación |
| Carga, vacío y error | **Cumple** | Componentes compartidos de Fase 1 reutilizados |
| Móvil y escritorio | **Cumple** | Playwright en escritorio y 360×800, sin overflow horizontal |
| Mantener sesión | **Cumple** | Test de cookie recaller y `remember_token`; E2E envía el check |
| Mostrar contraseña | **Cumple** | E2E comprueba el cambio del input a `type=text` |
| Regresión de Fase 1 | **Cumple** | Recorrido completo de Fase 1 pasa en ambos viewports |

## Comandos ejecutados

| Comprobación | Resultado |
|---|---|
| Backend SQLite | **31 tests, 223 aserciones** |
| Backend PostgreSQL 16 | **31 tests, 223 aserciones** |
| Pint | **Pasa** |
| Migración PostgreSQL | **Rollback y reaplicación de la nueva migración pasan** |
| ESLint | **Pasa** |
| TypeScript estricto | **Pasa** |
| Vitest | **5 tests pasan** |
| Build Nuxt/Docker | **Pasa** |
| Playwright | **4 recorridos pasan**: Fase 1 y ejercicios, escritorio y móvil |
| Docker Compose | **PostgreSQL, backend y frontend saludables** |

## Decisiones y límites

Los ejercicios pertenecen siempre al usuario. El archivo es la acción normal. Desde la Vertical 2, DELETE devuelve 422 cuando existe una referencia desde una rutina.

El siguiente incremento actual es la Vertical 3: sesiones reales y series ejecutadas. No se confunden las prescripciones de una rutina con resultados históricos.
