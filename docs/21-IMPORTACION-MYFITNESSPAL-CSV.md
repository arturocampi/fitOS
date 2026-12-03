# Importación de MyFitnessPal mediante CSV

Fecha: 2026-11-10. Estado: implementada y verificada.

## Uso

1. Abre Ajustes y busca «MyFitnessPal · archivos CSV».
2. Selecciona los CSV exportados de medidas y nutrición; el de ejercicios es opcional y se omitirá.
3. Comprueba tus unidades guardadas en Ajustes: se usan kg para métricas y lb para imperiales, sin selector adicional en el importador.
4. Pulsa «Previsualizar importación», revisa los registros y sus estados en las páginas de la tabla.
5. Marca la confirmación de pertenencia de los datos y pulsa «Confirmar importación».

Los pesos se consultan en Mi cuerpo y los resúmenes nutricionales en el Diario, eligiendo las fechas importadas. Ningún archivo se importa automáticamente al dejarlo en el repositorio.

## Esquema verificado

| Archivo | Cabeceras usadas | Destino |
|---|---|---|
| Medidas | `Fecha`, `Peso` | Medición privada en kg, con fecha y procedencia MyFitnessPal |
| Nutrición | `Fecha`, `Comida`, `Calorías`, `Grasa (g)`, `Carbohidratos (g)`, `Fibra`, `Proteínas (g)`, `export_headers.note` | Resumen privado por fecha y comida |
| Ejercicios | `Fecha`, `Ejercicio` y restantes columnas | Identificado como omitido |

Se comprobó la lectura de los archivos personales proporcionados: 29 pesos, 102 resúmenes nutricionales y 19 filas de ejercicios omitidas. Solo se inspeccionó el resultado del parser y sus recuentos: no se insertaron en cuentas, fixtures ni tests. Sus valores personales no se reproducen aquí. También se admiten las cabeceras equivalentes en inglés.

Los CSV no contienen hora, alimentos individuales ni gramos. La importación conserva sus datos como resúmenes y fechas, sin inventar ese detalle. Los micronutrientes, las medidas distintas del peso y los ejercicios quedan fuera del alcance. No hay conexión automática con MyFitnessPal.

## Revisión, validación y conflictos

- Hasta tres archivos `.csv` de 2 MB; UTF-8 con BOM opcional; coma, punto y coma o tabulador; punto o coma decimal.
- Hasta 10000 filas entre todos los archivos, con fechas válidas en `YYYY-MM-DD`, no futuras, números finitos y límites de dominio.
- Una fila inválida bloquea el lote completo y señala el archivo y fila, sin repetir el dato personal.
- El peso se convierte desde la unidad guardada en el perfil, sin inferirla de su magnitud ni aceptar una anulación desde el navegador. Los campos opcionales de unidad de clientes antiguos se ignoran en la selección efectiva de unidad.
- Duplicados idénticos del propio CSV o ya presentes en FitOS se omiten. Un peso distinto en la misma fecha o un resumen distinto para la misma fecha/comida se declara conflicto y no se sobrescribe.
- Se omite un resumen si ya hay ingestas propias del mismo tipo en ese día. Si después añades ingestas manuales a un día importado, el diario avisa de que ambas fuentes se suman.
- Para sustituir un resumen corregido, elimina el anterior desde el diario con confirmación y vuelve a importar.
- La revisión caduca a los 30 minutos y queda ligada a usuario, archivos, unidad y zona. Cambiar archivos o ajustes exige revisar otra vez.
- La confirmación es transaccional, vuelve a comprobar duplicados/conflictos y serializa las importaciones simultáneas del usuario.

## Persistencia y privacidad

Migración reversible `2026_11_10_000008_add_myfitnesspal_csv_imports`: añade fecha original y clave de importación a las mediciones y crea `nutrition_meal_summaries` con índices únicos por propietario. Los resúmenes se eliminan en cascada al borrar la cuenta.

El backend autentica ambas rutas de importación con Sanctum/CSRF y limita subidas. La eliminación de resúmenes usa Policy de propietario. El token de previsualización está cifrado y autenticado; no guarda registros personales. Los CSV se procesan en el temporal de la petición y no se almacenan como documentos. No hay credenciales de MyFitnessPal ni llamadas a servicios externos.

Los pesos importados exponen `time_precision: date`: la fecha del CSV es autoritativa, incluso tras cambiar la zona. La interfaz muestra únicamente la fecha y permite editar valores y notas conservando la fecha original. La previsualización tiene scroll vertical de hasta 58 % de la altura de pantalla y mantiene la paginación.

## Evidencia de verificación

- Backend SQLite: 70 pruebas y 742 aserciones.
- Backend PostgreSQL 16: 70 pruebas y 742 aserciones en una base exclusiva, eliminada tras las comprobaciones.
- Importador específico: 9 pruebas y 105 aserciones, que cubren validación, valores desconocidos/cero, unidades, BOM, delimitadores, duplicados, conflictos, edición, fechas, token, caducidad, consentimiento y acceso cruzado.
- Rollback y reaplicación de la migración en PostgreSQL: pasa.
- TypeScript estricto, ESLint y Vitest: pasan; 13 pruebas unitarias de frontend.
- Pint PSR-12: 195 archivos revisados.
- Build Nuxt y Docker: pasa; persiste el aviso no bloqueante del chunk ECharts de 500,13 kB.
- E2E de importación y regresión de diario, ajustes imperiales y Fase 1: 8 pruebas en escritorio y móvil, pasan.

Las pruebas E2E usan cuentas de prueba únicas, CSV sintéticos y API/PostgreSQL reales. No utilizan los CSV personales como datos de prueba.

Comandos de verificación ejecutados mediante contenedores de desarrollo con el código montado: `composer test`, `php vendor/bin/phpunit` con PostgreSQL de pruebas, `php vendor/bin/pint --test`, `php artisan migrate:rollback --step=1 --force`, `php artisan migrate --force`, `npm run lint`, `npm run typecheck`, `npm test` y `npx playwright test tests/e2e/myfitnesspal-import.spec.ts tests/e2e/nutrition-diary.spec.ts tests/e2e/imperial-settings.spec.ts tests/e2e/phase-one.spec.ts`. La aplicación local se actualizó con `docker compose up -d --build backend frontend`.
