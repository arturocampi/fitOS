# Adaptación responsive de FitOS

Fecha: 11/11/2026.

## Navegación

- A partir de 1025 px se conserva la barra lateral fija de desktop.
- Hasta 1024 px se muestra un botón «Menú» en la cabecera. En teléfonos estrechos se reduce al icono con nombre accesible «Abrir menú».
- El panel usa un `dialog` modal nativo: mantiene el foco dentro del menú y deja inactivo el contenido del fondo. Se cierra con Escape, el botón de cierre, un toque fuera o al elegir una sección.
- Al cerrar sin navegar, el foco vuelve al botón de apertura. Al navegar pasa al contenido principal. Se conserva la ruta activa y el breadcrumb.
- La cabecera permanece visible al desplazarse. El menú tiene scroll propio para llegar a todos los enlaces en pantallas bajas u orientación horizontal.
- Abrir el menú bloquea el scroll del fondo; cerrarlo o pasar a desktop restaura el estado anterior. El componente de navegación es compartido por ambas presentaciones.

## Contenido

Las trece secciones utilizan el mismo espacio responsive. Las tarjetas, formularios, filtros y acciones cambian de columnas o se distribuyen en varias líneas según el espacio disponible. Las rutinas y series se presentan en una estructura compacta. Los nombres largos pueden partirse y los controles de formulario permanecen dentro de la pantalla.

Las tablas conservan sus columnas y su desplazamiento horizontal dentro de su contenedor, sin ensanchar la página. Se mantiene el scroll acotado de los históricos. Los gráficos existentes se redimensionan mediante `ResizeObserver`; los diálogos usan la altura dinámica disponible y scroll interno. El diario reorganiza fecha, flechas y gráfico en teléfonos estrechos.

Los controles principales de navegación y acciones móviles tienen al menos 44 px de altura. Los campos móviles usan texto de 16 px para evitar el zoom automático al enfocarlos en iOS. Las zonas de scroll hacia detalles tienen margen para la cabecera fija.

## Verificación reproducible

Se usa el entorno aislado `docker-compose.audit.yml`, sin puertos publicados ni volúmenes de datos de la instalación personal. Los registros de prueba se crean mediante la interfaz y la API real protegida por CSRF. No se usan datos personales ni respuestas simuladas en la prueba responsive.

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml up -d --build
docker run --rm --network container:fitos-audit-backend-1 \
  -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble \
  npx playwright test responsive --project=desktop
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down
```

`frontend/tests/e2e/responsive.spec.ts` comprueba las trece secciones con datos y nombres largos a 320, 390, 768, 1024, 1025, 1280 y 1440 px de ancho; formularios abiertos a 320 px; diálogos de rutinas y gráficos; apertura, cierre, foco, Escape y fondo bloqueado; acceso al último enlace en horizontal a 844 × 390; y cambios de tamaño con el menú abierto. Genera capturas del menú móvil y de Ajustes.

Las pruebas de los flujos existentes también abren el menú en móvil mediante un helper compartido, siguiendo la nueva interacción real. Las comprobaciones visuales automatizadas se ejecutan con Chromium; no equivalen a una prueba física en todos los dispositivos o navegadores.

Resultados: 16 pruebas de navegador en desktop y 16 en móvil superadas, además de la comprobación responsive específica con los datos cargados en los siete anchos indicados. Las 24 pruebas unitarias del frontend, ESLint y la comprobación estricta de TypeScript completan la validación. La configuración de ESLint excluye las capturas e informes generados por Playwright.
