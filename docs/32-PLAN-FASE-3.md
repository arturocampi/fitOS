# Plan de Fase 3: informes e inteligencia

Se retoma tras el cierre local de Fase 2 y las mejoras de apariencia y administración.

Estado: **Vertical 1 implementada**. [Alcance y evidencia](33-INFORMES-PERSONALES.md). Las siguientes verticales siguen pendientes.

## Vertical 1 — Informes personales

- Semana natural (lunes a domingo), mes natural o intervalo personalizado de hasta 92 días, según la zona del perfil. Los períodos actuales terminan hoy y se identifican como en curso.
- Vista previa en `/reports` y descarga de un PDF real, generado localmente desde los datos propios. Incluye composición corporal, entrenamiento completado, nutrición y actividad.
- Fechas, unidades, muestras, ausencias y metodología explícitas. Los nutrientes desconocidos y los días sin registros se conservan como desconocidos. El volumen de entrenamiento se identifica como volumen conocido.
- Sin tablas nuevas: el informe se calcula al solicitarlo. La descarga comprueba que sus datos coinciden con la vista previa; un cambio requiere regenerarla. No se guardan copias permanentes ni enlaces públicos.
- Límites de intervalo, registros y frecuencia. Propiedad comprobada también para administradores. Generación PDF sin recursos remotos, PHP incrustado ni JavaScript.
- API, interfaz, exportación, permisos, pruebas en ambos motores, navegador y documentación completos antes de cerrar la vertical.

## Vertical 2 — Revisión de informes importados

Ampliar la extracción asistida solo cuando existan muestras de otros patrones. La plantilla Arboleaf ya implementada mantiene la revisión y confirmación de los datos. No introducir un OCR genérico ficticio.

## Vertical 3 — Reglas descriptivas auditables

Definir reglas, fuentes, umbrales y cobertura antes de implementarlas. Separar observaciones de recomendaciones. No aplicar ajustes automáticos a rutinas, objetivos, comidas o actividad.

## Vertical 4 — Decisiones e intervenciones

Propuestas revisables y registro pendiente/aceptada/rechazada/completada con referencia y ventana de seguimiento. Diseñar y comprobar el flujo antes de crear sus tablas.

## Vertical 5 — Proveedor de IA opcional

Interfaz desacoplada, consentimiento antes de enviar datos y secretos exclusivamente en servidor. Su implementación requiere elegir un proveedor y configurar acceso real; la app debe funcionar sin él.

## Criterios de la primera vertical

1. Períodos naturales correctos, incluidos febrero bisiesto, límites de año y cambios de horario.
2. Exclusión de días futuros y validación de intervalos y límites.
3. Composición corporal con primera/última muestra válida por métrica y diferencias con unidades correctas.
4. Solo series de trabajo realizadas en sesiones completadas; cargas desconocidas no inventadas.
5. Nutrición basada en snapshots e importaciones; ceros válidos, nulos y días ausentes distinguidos.
6. Pasos/cardio/sueño consistentes con Actividad y sus reglas de fecha local.
7. PDF legible con caracteres españoles, muestras, cobertura, fechas, unidades y metodología.
8. Acceso exclusivo a datos propios, incluidas cuentas administradoras y cuentas desactivadas.
9. Descarga privada, sin archivos permanentes ni solicitudes externas; entradas de usuario escapadas.
10. Detección de cambios entre vista previa y exportación.
11. Vista responsive, estados vacío/carga/error y descarga real en navegador.
12. PHPUnit en SQLite/PostgreSQL, Pint, ESLint, TypeScript, Vitest, build y regresión relacionada ejecutados y documentados.
