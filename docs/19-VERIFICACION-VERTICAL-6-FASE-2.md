# Verificación de la Vertical 6 de Fase 2

Fecha: 2026-11-10. Estado: **completada y verificada**.

## Alcance entregado

- Migración reversible para `meal_templates` y `meal_template_items`, con propietario, alimento, ración opcional, gramos y posición.
- CRUD privado y paginado bajo `/api/v1/nutrition/meals`, búsqueda por nombre/notas e ítems anidados.
- Alta, edición, retirada y reordenación transaccional de alimentos de una comida.
- Totales calculados desde los valores actuales del alimento. Cada nutriente declara su completitud; una ausencia produce `null` y cero se conserva.
- Los gramos del ítem quedan guardados como cantidad efectiva. La ración es una ayuda opcional y puede borrarse sin alterar esos gramos.
- Borrado de alimentos bloqueado con 422 mientras estén referenciados; borrar una ración solo limpia su referencia.
- Constructor responsive en `/nutrition/meals`, con previsualización de totales antes de guardar, estados vacío/carga/error, orden accesible y enlace a la biblioteca.
- Navegación de Nutrición ampliada con Alimentos y Comidas.
- Sin diario, objetivos macro, recomendaciones, catálogo externo ni datos de producción ficticios.

## Seguridad y contratos

- Policies para comida e ítem, Form Requests, API Resources y consultas iniciadas desde la relación del usuario.
- Un usuario ajeno no puede listar, leer, editar, borrar, añadir ni reordenar recursos de otro; las rutas ligadas responden 403.
- El servicio comprueba que el alimento sea propio y que la ración pertenezca al alimento seleccionado.
- La reordenación exige la secuencia completa sin duplicados y usa posiciones temporales dentro de una transacción.
- La edición de un alimento recalcula la plantilla, como exige este dominio no histórico. La futura ingesta de Vertical 7 usará snapshots.
- Registro e inicio de sesión mantienen sus límites de 20 intentos por IP y 5 por correo, con claves separadas por operación para evitar interferencias legítimas.

## Resultados ejecutados

| Comprobación | Resultado |
|---|---|
| Tests específicos de comidas en SQLite | **7 pruebas, 82 aserciones** |
| Suite backend completa en SQLite | **53 pruebas, 523 aserciones** |
| Suite backend completa en PostgreSQL 16 (`fitos_test`) | **53 pruebas, 523 aserciones** |
| Rollback y reaplicación de migración Vertical 6 en PostgreSQL | **Pasa** |
| Laravel Pint PSR-12 | **158 archivos, pasa** |
| TypeScript estricto | **Pasa** |
| ESLint | **Pasa** |
| Vitest | **11 pruebas, pasa** |
| Build Nuxt/Nitro | **Pasa**; aviso no bloqueante del chunk ECharts de 500,13 kB |
| Playwright completo, escritorio y 360 px | **16 pruebas, pasa** |
| Rutas de nutrición | **17 rutas autenticadas** |
| Docker Compose | **migración aplicada; tres servicios saludables** |

La base PostgreSQL exclusiva `fitos_test` se eliminó tras las comprobaciones. El E2E usa cuentas ficticias únicas y API/PostgreSQL reales; crea un alimento y una ración, construye una comida, comprueba el cálculo previo, edita gramos, recarga para verificar persistencia y valida la ausencia de desbordamiento horizontal.

## Límites y siguiente paso

Una comida reutilizable refleja siempre la biblioteca actual y todavía no constituye un registro histórico. La Vertical 7 añadirá diario nutricional, objetivos opcionales y snapshots por ingesta para que editar o borrar después una plantilla no reescriba el pasado.
