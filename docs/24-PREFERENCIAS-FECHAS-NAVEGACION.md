# Preferencias de fechas, comidas y navegación

Fecha de entrega: 2026-11-10.

## Funcionalidad

- Favicon y marca comparten `frontend/public/favicon.svg`, con el icono de FitOS.
- Mi cuerpo: Detalle abre, enfoca y desplaza al panel de la medición. Se respeta movimiento reducido.
- Diario: controles centrados y ampliados, con las dos flechas, selector y Gráfico; sin etiqueta visible Fecha ni zona horaria. El selector conserva su nombre accesible y los controles se adaptan al ancho móvil.
- Objetivos nutricionales: `Hasta (Opcional, inclusive)` en la misma etiqueta del campo.
- Gráfico del diario: barras apiladas, proteínas azules, carbohidratos amarillos y grasas rosas, con leyenda y tabla accesible. Incluye tanto ingestas como CSV y conserva los nombres personalizados.
- Ajustes: formato DD/MM/YYYY o MM/DD/YYYY persistido por usuario. Se aplica a todas las fechas mostradas y editables, incluyendo cumpleaños, filtros, objetivos, históricos, sesiones, ejes/tooltips, CSV y revisión PDF.
- Los selectores permiten texto en el formato elegido y calendario nativo; rechazan fechas imposibles y mantienen ISO para comunicarse con la API. Una fecha confirmada solo emite un cambio, evitando recargas al salir del campo que interceptaban el clic en Gráfico.
- Resumen: Custom comparte estilo y estado seleccionado con los demás períodos. Permite Desde/Hasta inclusivos y Aplicar período, usando los filtros existentes del dashboard.
- Ajustes: nombres personalizados para cada nombre original importado desde MyFitnessPal. Guardar es explícito; dejar vacío recupera el nombre del CSV. Se conservan valores, fecha, nombre fuente y detección de duplicados.
- Importar reúne archivos CSV y documentos PDF/JPG/PNG, inmediatamente antes de Ajustes. La URL principal es `/imports`; `/body/documents` continúa funcionando para enlaces anteriores.
- Barra lateral sin los tres textos retirados. Las migas indican sección y pantalla actual con `aria-current`, por ejemplo FitOS / Nutrición / Diario.

## Esquema y permisos

La migración `2026_11_10_000009_add_display_preferences_to_profiles` añade `date_format` (valor inicial DD/MM/YYYY) e `imported_meal_names` (JSON nullable). Es reversible. No modifica mediciones, ingestas ni objetivos.

GET `/me/imported-meal-names` devuelve únicamente los nombres distintos de los CSV del usuario autenticado. PATCH `/me/profile` valida ambos campos nuevos; un alias ajeno se rechaza. El diario devuelve el nombre efectivo y `original_meal_name`, manteniendo la identidad original en almacenamiento. Las subidas y descargas conservan sus autorizaciones existentes.

Las fechas civiles permanecen `YYYY-MM-DD` en API/base. Los instantes se conservan UTC y se presentan en la zona del perfil; cambiar formato no cambia el día ni el instante original.

## Criterios del gráfico

El aporte energético de los tres macros es estimado: 4 kcal/g para proteína y carbohidratos, 9 kcal/g para grasa. No se asigna la fibra a esos segmentos. La energía declarada se mantiene aparte como total registrado y en la tabla; no se fuerza una coincidencia con la suma estimada. Un macro desconocido omite su segmento y avisa de barra parcial; cero conocido sigue siendo cero.

Los gráficos incluyen descripciones accesibles propias en español y tablas alternativas, evitando la descripción automática de ECharts que podía incluir valores internos de apilado y fechas sin el formato elegido.

## Archivos principales

- Backend: modelo de perfil, migración, ProfileRequest, AuthController, UserResource, NutritionMealSummaryResource y rutas.
- Fechas: `services/dates.ts`, `composables/useDates.ts`, `components/DateInput.vue` y sus consumidores en páginas y gráficos.
- Comidas/gráfico: `ImportedMealNames.vue`, `MyFitnessPalImport.vue`, `services/nutritionEnergy.ts`, `NutritionEnergyDialog.vue`, `NutritionEnergyChart.client.vue`.
- Navegación: `services/navigation.ts`, layout, página de importación, favicon y configuración Nuxt.
- Pruebas: `DisplayPreferencesTest.php`, regresión de duplicados CSV, pruebas unitarias de fechas/componentes/macros y Playwright de preferencias e importaciones.

## Verificación

- Backend SQLite y PostgreSQL 16: 89 pruebas, 892 aserciones en cada motor. PostgreSQL se ejecutó en una base exclusiva que se eliminó al terminar.
- La última migración se revirtió y reaplicó correctamente en esa base PostgreSQL de pruebas.
- `composer test` y `composer lint`: pasan. Pint comprueba 209 archivos con PSR-12.
- ESLint y TypeScript estricto: pasan.
- Vitest: 20 pruebas, todas pasan, incluyendo entradas de fecha inválidas, zonas horarias, cambio único por confirmación y separación de macros desconocidos/cero.
- Playwright: 14 casos distintos verificados en escritorio y móvil sobre preferencias, importación CSV/PDF, históricos, diario, ajustes imperiales y flujo completo de Fase 1. El primer pase conjunto completó 13 de 14; el caso de teclado falló al enviar Tab antes de montar Nuxt. Se corrigió la espera del test y se repitió Fase 1 en ambos tamaños: 2 de 2 pasan.
- Las pruebas verifican persistencia tras recarga, original/alias/restauración de nombres, Custom inclusivo, foco y desplazamiento a Detalle, tabla del gráfico, navegación, CSRF y permisos multiusuario. Utilizan archivos y cuentas sintéticos.
- Build Nuxt y Docker: pasan. Migración aplicada al arrancar el backend. Backend, frontend y PostgreSQL saludables; aplicación local actualizada.
- Revisión visual de las capturas del diálogo en escritorio y 360 px: leyenda, tres colores y nombres personalizados correctos; tabla desplazable dentro del diálogo móvil. El recorrido de preferencias se repitió en ambos tamaños y pasó.

Comandos ejecutados en contenedores: `composer test`, `composer lint`, `php vendor/bin/phpunit` con SQLite/PostgreSQL de pruebas, `php artisan migrate:rollback --step=1 --force`, `php artisan migrate --force`, `npm run lint`, `npm run typecheck`, `npm test`, `docker compose up -d --build backend frontend`, `docker compose up -d --build --no-deps frontend` y Playwright sobre `display-preferences`, `history-and-diary`, `myfitnesspal-import`, `document-import`, `phase-one`, `imperial-settings` y `nutrition-diary`.

No quedan bloqueos de este alcance. Las limitaciones del importador de PDF y del CSV siguen documentadas en sus capítulos; este incremento no amplía sus formatos compatibles.

## Tarjeta de Arboleaf

El bloque de subida de Arboleaf comparte ahora los estilos `import-panel` e `import-form` con MyFitnessPal: cabecera a la izquierda, mismo borde, espaciado, ancho de formulario, selector y botón gris. Sustituye la zona centrada de borde discontinuo. Mantiene arrastrar/seleccionar archivos, los informes privados y el flujo de revisión y confirmación existente. No se modifica la lectura PDF ni el contrato de la API.

Verificación de este ajuste: `npm run lint`, `npm run typecheck` y build Docker correctos; `npx playwright test document-import myfitnesspal-import` completa 4 de 4 casos en escritorio y móvil. Revisadas visualmente las tarjetas en ambos tamaños. Frontend reconstruido con `docker compose up -d --build --no-deps frontend`; los tres servicios permanecen saludables.
