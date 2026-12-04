# Laboratorio de estilos

Fecha: 11/11/2026.

Acceso autenticado desde **Ajustes → Apariencia → Probar estilos**, o directamente en `/style-lab`.

## Uso

El laboratorio presenta componentes representativos de FitOS con datos de ejemplo: navegación, tarjetas, tendencia corporal, tabla de pesos y controles de formulario. La referencia actual queda junto a la alternativa para compararlas. Se puede ocultar la referencia para ampliar la alternativa, cambiar la densidad entre compacta y espaciosa, y limitar la vista a 360 px para simular un teléfono.

| Estilo | Dirección visual |
| --- | --- |
| FitOS actual | Azul noche y cian, con tarjetas redondeadas. |
| Claro esencial | Fondos claros, líneas limpias y acento azul. |
| Grafito | Grises neutros, contornos definidos y violeta. |
| Editorial arena | Fondos cálidos, títulos con serif y terracota. |

La selección se guarda en la URL mediante los parámetros `style`, `density`, `compare` y `viewport`. Se puede marcar la página o compartir su dirección; quien la abra necesita su propia sesión de FitOS. Los parámetros desconocidos se resuelven a opciones válidas. Los ejemplos respetan el formato de fecha y las unidades del usuario.

Estas opciones solo cambian la vista previa: no se guarda un tema en el perfil, no se modifica el aspecto de otras páginas y no se escriben registros. El formulario de prueba muestra una confirmación local. La aplicación de un diseño elegido al resto de FitOS queda para una decisión posterior.

## Archivos

- `frontend/pages/style-lab.vue`: controles, URL y comparación.
- `frontend/components/StylePreview.vue`: ejemplos reutilizados por cada alternativa.
- `frontend/services/styleLab.ts`: catálogo de opciones permitidas.
- `frontend/assets/style-lab/base.css`: estructura aislada del laboratorio y las vistas previas.
- `frontend/assets/style-lab/{current,paper,graphite,sand}.css`: hojas independientes con colores, fuentes locales, bordes, radios y sombras de cada diseño.

Las reglas se limitan a `.style-lab`, sus clases específicas y `.style-preview[data-preset]`; no se cambian los colores globales ni se cargan fuentes o recursos externos. Las vistas usan consultas de contenedor para adaptar su estructura a su propio ancho.

## Verificación

La prueba `frontend/tests/e2e/style-lab.spec.ts` se ejecuta en el entorno aislado `docker-compose.audit.yml`, en desktop y móvil. Comprueba las cuatro paletas, comparación, densidad, anchura móvil, controles, recuperación de opciones tras recargar, valores desconocidos, ausencia de desbordamiento a 320/768/1440 px y conservación de los colores globales al salir. También comprueba que la prueba visual no envíe solicitudes de escritura al servidor.

Resultado: 6 pruebas de navegador superadas (laboratorio, preferencias y recorrido responsive, en desktop y móvil), 24 pruebas unitarias del frontend correctas, ESLint y comprobación estricta de TypeScript sin errores. Las pruebas de navegador usan Chromium.

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml up -d --build --wait
docker run --rm --network container:fitos-audit-backend-1 \
  -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble \
  npx playwright test style-lab
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down
```
