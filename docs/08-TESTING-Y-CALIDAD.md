# Pruebas y calidad

## Backend
- Tests de auth, perfil y CRUD de mediciones.
- Tests de validación y cálculos: IMC, masa grasa, puntos porcentuales, división por cero, nulos, objetivos ascendentes/descendentes.
- Tests de aislamiento entre usuarios en cada endpoint y descarga.
- Tests de documentos: tipo inválido, tamaño excesivo, vinculación cruzada, borrado y descarga.
- Tests de migraciones y factories.
- Ejecutar Laravel Pint y suite PHPUnit/Pest.

## Frontend
- TypeScript estricto, lint, build.
- Tests de componentes de métricas y formularios con Vitest.
- Pruebas E2E Playwright: registro/login, crear medición, visualizar gráfico, comparar, crear objetivo, subir documento y descargarlo.
- Verificar vacío/carga/error, móvil y teclado.

## Reglas
No marcar tests como pasados si no se ejecutaron. Si una dependencia impide ejecutarlos, describir el bloqueo y comando exacto. Evitar snapshots frágiles. Pruebas deterministas con datos ficticios.

## Entregables técnicos
README de instalación, `.env.example`, migraciones, factories, tests, comandos para levantar servicios, documentación de API y registro de decisiones.
