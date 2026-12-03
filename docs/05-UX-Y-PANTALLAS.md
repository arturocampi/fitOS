# UX y pantallas

## Estilo
FitOS: dashboard deportivo premium, minimalista, sin saturación. Paleta oscura: fondo `#0B1120`, superficies `#111827`, tarjetas `#1F2937`, acento azul `#42C5F5`, texto `#F9FAFB`, secundario `#9CA3AF`. Modo claro opcional si no retrasa MVP.

## Navegación Fase 1
Sidebar escritorio, navegación móvil clara: Dashboard `/dashboard`, Mi cuerpo `/body`, Documentos `/body/documents`, Objetivos `/goals`, Ajustes `/settings`. Mostrar módulos futuros como roadmap solo si están claramente deshabilitados; preferir ocultarlos.

## Dashboard
Tarjetas: peso, grasa %, masa grasa, músculo esquelético, objetivo activo, última medición. Cada una indica fecha, unidad y cambio respecto al registro anterior si existe. Gráfico ECharts con filtros 7/30/90 días, 6/12 meses, todo. Estados sin datos con CTA para crear primera medición.

## Mi cuerpo
Listado con búsqueda/filtros temporales, botón añadir, formulario con campos opcionales, detalle y edición, eliminación con confirmación. Comparador de dos mediciones con diferencias y puntos porcentuales. Mostrar procedencia y datos estimados.

## Documentos
Drag & drop accesible y selector de archivos, progreso de carga, errores claros, historial y descarga autenticada. Vincular archivo a medición y formulario manual de transcripción. No simular OCR.

## Objetivos
Crear/editar meta cuantitativa, fechas, progreso, estado. Explicar progreso cuando faltan mediciones.

## Calidad UX
Accesibilidad WCAG 2.2 AA como objetivo: teclado, foco visible, etiquetas, contraste, lectores de pantalla. No depender solo de color. Formatos españoles, kg/cm, fechas locales. Skeletons, estados de error y vacío, toasts discretos. Pantallas móviles de 360 px y escritorio amplio.
