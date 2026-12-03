# Temas de usuario

Fecha: 11/11/2026.

## Uso

El botón de sol/luna de la cabecera alterna entre **FitOS actual (oscuro)** y **Claro esencial (claro)**. También aparece en **Ajustes → Apariencia**, junto al nombre del tema activo. En pantallas pequeñas el botón de cabecera muestra solo el icono, con nombre accesible y descripción del tema al que cambiará.

Se guarda una preferencia por cuenta. Se recupera al recargar y al entrar desde un navegador distinto. Con el [portal de administración](31-PORTAL-ADMINISTRACION.md), las cuentas nuevas siguen el tema predeterminado del sitio hasta elegir uno personal; la pantalla de acceso también usa ese valor. Las elecciones anteriores se conservan como personales. Después de autenticarse prevalece siempre la preferencia efectiva de la cuenta. No hay sincronización instantánea entre pestañas: una pestaña ya abierta recupera la preferencia al recargar.

La petición se completa antes de aplicar el cambio. Si falla, se mantiene el tema anterior y se muestra un error. Mientras se guarda, los botones quedan deshabilitados para evitar escrituras duplicadas. El laboratorio continúa ofreciendo sus cuatro variantes aisladas y no cambia la preferencia al probarlas.

## Implementación

- Migración `2026_11_11_000011_add_theme_to_user_profiles.php`: columna `theme` con valor inicial `dark`, reversible.
- `ProfileRequest` valida exclusivamente `dark` y `light`; `UserResource` devuelve la preferencia. Se utiliza el PATCH parcial de perfil ya protegido por autenticación y CSRF.
- `useTheme` coordina guardado, nombre activo y colores de los gráficos; `theme.client.ts` conecta la preferencia con Nuxt Color Mode y la paleta de Nuxt UI.
- `assets/themes.css` define los colores semánticos del tema claro. `main.css` conserva los colores originales como valores de reserva del oscuro y usa variables para fondos, texto, bordes, estados, formularios y navegación.
- Los cuatro gráficos ECharts observan el tema y se redibujan con ejes, leyendas, trazos y tooltips adecuados. Los macros conservan la distinción azul, amarillo y rosa, con tonos más oscuros sobre fondo claro.
- Los guardados parciales de apariencia, perfil y nombres de comidas actualizan en el cliente solo las preferencias correspondientes, para evitar reemplazar cambios recientes de las otras secciones.

## Verificación

La nueva prueba de backend comprueba valores iniciales, persistencia, validación, conservación de otros campos, autenticación y separación entre cuentas. La prueba de navegador usa API y sesiones reales para recorrer las trece secciones en claro, comprobar formularios y gráficos, recargar, iniciar sesión en otro navegador y cambiar de cuenta. También simula un fallo de red al guardar y comprueba que se conserva el tema anterior.

Las pruebas se ejecutan en `docker-compose.audit.yml`, separado de la instalación personal. Los recorridos existentes de desktop y móvil verifican que la navegación y los flujos anteriores siguen funcionando. Las capturas de `themes.spec.ts` permiten revisar el resumen y el gráfico nutricional en claro. Las pruebas visuales usan Chromium.

Resultados: 129 pruebas y 1131 aserciones de backend tanto en SQLite como en PostgreSQL 16; 14 migraciones con rollback individual y reaplicación en ambos motores; 24 pruebas unitarias de frontend; 36 pruebas de navegador (18 por tamaño); ESLint, TypeScript y Pint correctos. Los casos de temas se ejecutaron por separado y el resto de la suite se ejecutó en bloques por proyecto, reiniciando el entorno desechable entre bloques para respetar el límite real de registros de cuentas.
