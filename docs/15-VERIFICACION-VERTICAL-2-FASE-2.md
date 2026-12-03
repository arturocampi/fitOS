# Verificación de Fase 2 · Vertical 2

Fecha: **2026-11-09**. Estado: **implementada y verificada**.

## Alcance entregado

- Planes privados con nombre, descripción y estado explícito borrador/activo/archivado.
- Días y ejercicios planificados en orden persistente, con reordenación transaccional.
- Series, rango de repeticiones, carga externa, descanso y RIR/RPE por ejercicio de la rutina.
- Constructor responsive en `/training/plans`; biblioteca separada en `/training/exercises`.
- Ejercicios simplificados: sin zona ni grupo muscular secundario; selección visual de músculo principal y equipo.
- Borrado físico bloqueado cuando un ejercicio está referenciado; archivo/reactivación permanece disponible.
- Sesión persistente comprobada eliminando la cookie de sesión y conservando solo la cookie de recuerdo.
- Perfil métrico/imperial con conversión UI↔valores canónicos, altura, fecha de nacimiento, sexo al nacer y zona horaria; el peso sigue en mediciones.

## Seguridad y reglas de dominio

- Planes, días, prescripciones y ejercicios se autorizan por propietario, también en rutas anidadas.
- No se puede enlazar un ejercicio ajeno ni reordenar con IDs ajenos, ausentes o duplicados.
- Altas, bajas, compactación y reordenación se ejecutan en transacción.
- Ningún plan se activa, archiva o modifica automáticamente; no se sugieren cargas.
- La API almacena kg/cm; la preferencia imperial solo convierte entrada y presentación.

## Evidencia

| Comprobación | Resultado |
|---|---|
| Backend SQLite | **34 tests, 255 aserciones** |
| Backend PostgreSQL 16 aislado | **34 tests, 255 aserciones** |
| Pint PSR-12 | **Pasa, 96 archivos** |
| Migraciones en PostgreSQL local | **Aplicadas; servicios saludables** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa sin errores** |
| Vitest | **7 tests pasan** |
| Build Nuxt/Docker | **Pasa** |
| Playwright | **10 recorridos pasan**: biblioteca, Fase 1, sesión recordada, unidades imperiales y rutinas en escritorio/móvil |

## Límites

Una prescripción indica qué se pretende realizar; no registra lo realizado. Iniciar/terminar entrenamientos, series reales, snapshots históricos, volumen y récords corresponden a las Verticales 3 y 4. No se han añadido catálogos globales, seeds de producción, automatizaciones ni integraciones externas.
