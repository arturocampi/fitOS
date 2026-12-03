# Verificación de Fase 2 · Vertical 3

Fecha: **2026-11-09**. Estado: **implementada y verificada**.

## Alcance entregado

- Sesiones privadas libres o iniciadas desde un día de rutina.
- Snapshot transaccional de plan, día, ejercicios, taxonomía y prescripción; los cambios posteriores en la biblioteca no alteran el historial.
- Series reales con tipo, carga externa nullable, repeticiones, RIR/RPE, descanso, notas y marca de realizada.
- Filas objetivo inicialmente vacías: FitOS no declara como realizado lo que solo estaba planificado.
- Completar, cancelar y reabrir mediante acciones explícitas y confirmadas; sesiones cerradas bloqueadas.
- Historial paginado y filtrable, unidades métricas/imperiales y pantalla responsive `/training/sessions`.
- Inicio directo desde cada día del constructor de rutinas y navegación «Entrenar».

## Seguridad e integridad

- Policies de propietario para sesión, ejercicio de sesión y serie; los vínculos a días/ejercicios ajenos se rechazan.
- UUID idempotente en inicio de sesión, ejercicio añadido y serie nueva para evitar duplicados en reintentos.
- Inicio y copia en transacción; borrados compactan posiciones sin alterar snapshots restantes.
- Una sesión solo se completa si existe al menos una serie realizada; una serie realizada exige repeticiones.
- Ausencias permanecen `null`; no se fabrican repeticiones, cargas ni esfuerzo. No hay sugerencias o incrementos automáticos.
- La migración es reversible y usa cascada para datos propios de la sesión y `nullOnDelete` para referencias históricas opcionales.

## Evidencia

| Comprobación | Resultado |
|---|---|
| Backend SQLite | **38 tests, 312 aserciones** |
| Backend PostgreSQL 16 aislado | **38 tests, 312 aserciones** |
| Casos específicos de sesiones | **4 tests, 57 aserciones** |
| Migración PostgreSQL | **Aplicar → rollback de Vertical 3 → reaplicar: pasa** |
| Pint PSR-12 | **Pasa, 119 archivos** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa sin errores** |
| Vitest | **7 tests pasan** |
| Build Nuxt/Docker | **Pasa; tres servicios saludables** |
| Playwright | **12 recorridos pasan**: Fase 1, sesión recordada, unidades, biblioteca, rutinas y entrenamiento real en escritorio/móvil |

El E2E de entrenamiento crea datos propios, inicia una rutina, guarda 32,5 kg, 9 repeticiones y RIR 1,5 en una serie realizada, completa la sesión, recarga el navegador y verifica el historial persistido. La regresión detectó y corrigió una carrera entre la sincronización inicial y el primer borrador de serie; la edición ahora se habilita después de sincronizar.

## Límites

No se calculan todavía volumen, mejores series ni 1RM estimado; corresponden a la Vertical 4 y deberán usar exclusivamente sesiones completadas y datos conocidos. Tampoco se prescribe la siguiente carga ni se cambia una rutina desde el historial.
