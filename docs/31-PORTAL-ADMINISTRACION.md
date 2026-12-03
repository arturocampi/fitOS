# Portal de administración

Fecha: 11/11/2026.

## Acceso y alcance

Las cuentas tienen rol `user` o `admin` y estado activo/desactivado. La migración mantiene activas las cuentas existentes con rol de usuario; no otorga permisos automáticamente por orden de registro. La primera promoción se realiza con `fitos:make-admin` desde la consola local y queda registrada. El panel `/admin` aparece en el menú solo para administradores, con la navegación móvil y los dos temas de la aplicación.

- **Resumen:** cuentas registradas/activas, administradores activos, documentos y tamaño total registrado en sus metadatos. No consulta archivos ni muestra datos de salud globales.
- **Usuarios:** búsqueda por nombre/correo, filtros de rol y estado, paginación e historial con scroll acotado. Permite cambiar el rol y activar/desactivar una cuenta tras confirmar el destino. No permite cambiar contraseñas, nombres, correos ni eliminar cuentas.
- **Apariencia:** tema predeterminado oscuro o claro. Se aplica a la pantalla de acceso y a las cuentas nuevas que siguen el sitio; las elecciones personales tienen prioridad. Cambiarlo no sobrescribe las preferencias personales existentes.
- **Registro de acciones:** actor, destino, fecha y cambios de rol, estado o tema. Filtro por tipo y paginación. Las promociones de consola identifican el origen como «Consola local». No registra contraseñas, tokens, contenido de documentos ni métricas personales.

## Controles

La API exige autenticación, cuenta activa y rol administrador. No hay excepciones administrativas en las políticas de mediciones, documentos, entrenamiento o nutrición: siguen siendo privados del propietario. Registro y edición de perfil rechazan los campos de privilegios. La ruta frontend también consulta los permisos al abrir el panel.

El singleton de configuración se bloquea en las transacciones de permisos/estado y en la promoción inicial. Esto serializa los cambios sobre distintos administradores y evita quitar o desactivar al último administrador activo con solicitudes paralelas. Después del bloqueo se vuelve a comprobar el estado del actor. Usuarios y configuración tienen una versión de edición: si otra acción los ha cambiado, se devuelve 409 y hay que recargar antes de guardar.

La desactivación conserva los registros privados, elimina las sesiones de la cuenta y rota su token de recuerdo dentro de la misma transacción que el registro administrativo. La siguiente petición protegida se rechaza y el frontend vuelve al acceso. La reactivación requiere un inicio de sesión nuevo. Los intentos bloqueados y los cambios sin diferencias no crean entradas de éxito en el registro. Un fallo al escribir la entrada administrativa revierte la mutación.

La cuenta de un administrador puede perder su propio rol o desactivarse si queda otro administrador activo. Al hacerlo desde el panel, se actualiza su acceso o se vuelve a iniciar sesión según corresponda.

## Datos y tema

La migración añade `role`, `is_active` y `admin_version` a `users`, `uses_site_theme` a perfiles, y las tablas `site_settings` y `admin_audit_logs`. Se conserva la elección previa de tema de cada cuenta. Las nuevas siguen el sitio hasta su primera elección personal. `/me` devuelve el tema efectivo y la marca de seguimiento; `/site` es público y devuelve exclusivamente `default_theme`.

El cambio del tema del sitio se refleja al cargar la aplicación o refrescar el perfil. No hay propagación instantánea entre todas las pestañas abiertas. Logo, nombre, colores de marca, invitaciones, recuperación de contraseña y borrado de cuentas quedan fuera de esta primera versión.

## Verificación reproducible

La cuenta sintética del navegador solo puede prepararse con `FITOS_AUDIT_FIXTURES=1`, definido exclusivamente en `docker-compose.audit.yml`. El script rechaza ejecutarse sin esa marca y solo admite los proyectos `desktop` y `mobile`. No se ejecuta automáticamente al arrancar ni prepara usuarios en la instalación habitual.

```bash
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml up -d --build --wait
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml run --rm --no-deps \
  --user 1000:1000 -v "$PWD/backend:/app" backend \
  php tests/Support/seed-administration-browser.php desktop
docker run --rm -e FITOS_ADMIN_E2E=1 --network container:fitos-audit-backend-1 \
  -v "$PWD/frontend:/app" -w /app \
  mcr.microsoft.com/playwright:v1.65.0-noble \
  npx playwright test administration --project=desktop
docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down
```

Para móvil se repite con un entorno audit nuevo y `mobile` en ambos comandos. La prueba requiere habilitación explícita; la suite habitual la omite si no se ha preparado el entorno. El navegador verifica sesiones, cookies de recuerdo, cuentas propias, permisos ajenos, cambios de tema, versiones obsoletas, registro y solicitudes concurrentes reales. Las capturas usan cuentas y valores sintéticos. Los recorridos existentes se ejecutan también por bloques, respetando los límites de registro de cuentas.

La configuración de PHPUnit reserva 256 MiB para que la generación del PDF sintético con GD y la suite ampliada puedan ejecutarse juntas; no cambia el límite del servidor de la aplicación.

Resultados: 141 pruebas de backend y 1239 aserciones tanto en SQLite como en PostgreSQL 16; 15 migraciones con rollback individual y reaplicación en ambos motores; 24 pruebas unitarias de frontend; ESLint, TypeScript y Pint correctos. La administración se verifica en desktop y móvil con la cuenta de pruebas habilitada, y se repiten los 36 casos existentes de navegador por bloques: 38 casos correctos en total. Una ejecución móvil interrumpida se completó repitiendo sus seis casos pendientes; no quedan comprobaciones fallidas pendientes. El recorrido responsive espera también la restauración asíncrona del scroll al cambiar de tamaño con el menú abierto.

Actualización local completada: frontend, backend y PostgreSQL saludables; migración aplicada y primera cuenta indicada por el propietario promovida mediante el comando local, con su entrada administrativa. Los recuentos de usuarios, mediciones, documentos, entrenamientos, ingestas y pasos coinciden antes y después de la actualización. Las peticiones anónimas a usuarios y registro administrativos devuelven 401; el proyecto de pruebas se ha retirado.
