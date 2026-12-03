# Verificación de Fase 2 · Vertical 4

Fecha: **2026-11-09**. Estado: **implementada y verificada**.

## Alcance entregado

- Consulta de volumen externo por sesión y total del intervalo, sin tablas de caché ni migraciones nuevas.
- Mayor carga observada, mejor serie por volumen y 1RM estimado por ejercicio.
- Filtros por intervalo local y ejercicio propio, incluidos ejercicios archivados.
- Página responsive `/training/progress`, accesible desde la navegación y desde la ejecución de entrenamientos.
- Conversión de kg a lb en la presentación imperial, manteniendo kg canónicos en API.
- Gráfico ECharts con imports selectivos, puntos nulos no conectados y tabla accesible alternativa.

## Metodología y seguridad

- Solo se consultan sesiones completadas del propietario.
- Volumen = `load_kg × repetitions` en series `working` realizadas con ambos datos conocidos.
- Calentamientos, tipos separados `drop`/`failure`, series no realizadas y sesiones abiertas/canceladas se excluyen.
- Carga desconocida permanece null; carga cero sigue siendo cero. Nunca se añade peso corporal.
- Mayor carga y mejor serie son observaciones reales. El 1RM se etiqueta como estimación Epley y se limita a carga positiva y 1–10 repeticiones.
- Un ejercicio ajeno se rechaza con 422; datos y agregados de otros usuarios no aparecen.
- No se recomienda la siguiente carga ni se modifica ningún plan, sesión u objetivo.

## Evidencia

| Comprobación | Resultado |
|---|---|
| Backend SQLite | **41 tests, 358 aserciones** |
| Backend PostgreSQL 16 aislado | **41 tests, 358 aserciones** |
| Casos específicos de analítica | **3 tests, 46 aserciones** |
| Pint PSR-12 | **Pasa, 125 archivos** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa sin errores** |
| Vitest | **7 tests pasan** |
| Build Nuxt/Docker | **Pasa; tres servicios saludables** |
| Playwright | **12 recorridos pasan** en escritorio y móvil |

El E2E registra una serie real de 32,5 kg por 9 repeticiones, completa la sesión y verifica en Progreso un volumen de 292,5 kg y un 1RM estimado Epley de 42,25 kg. También abre la tabla del gráfico y comprueba que no existe desbordamiento horizontal a 360 px.

## Límites

El 1RM es una aproximación matemática, no una prueba real ni una recomendación. El volumen representa carga externa y no pretende comparar de forma directa ejercicios o técnicas diferentes. No se calculan tendencias causales ni se generan cambios automáticos. La siguiente vertical planificada es la biblioteca personal de alimentos y raciones.
