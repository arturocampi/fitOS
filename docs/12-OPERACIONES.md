# Operaciones, despliegue y mantenimiento

## Local
Docker Compose con PostgreSQL persistente y contenedores backend/frontend. Proporcionar `.env.example` para cada servicio y comandos para instalar dependencias, migrar, probar, crear usuario y levantar app. No incluir contraseñas reales. Usar healthchecks y esperas de DB.

## Producción futura
HTTPS, secretos en variables de entorno, backups cifrados, almacenamiento privado persistente, logs sin datos de salud, actualización de dependencias, límites de subida y monitorización. Separar entornos y deshabilitar debug.

## Primera cuenta administradora

Tras aplicar las migraciones, usa el correo de una cuenta existente y activa:

```bash
docker compose exec backend php artisan fitos:make-admin correo@example.com
```

El comando no crea usuarios ni contraseñas y no habilita cuentas desactivadas. Registra la promoción como realizada desde «Consola local» y es idempotente si ya tiene el rol. Recarga la app: aparecerá **Administración**. Los registros normales siempre crean usuarios sin privilegios administrativos. Las promociones siguientes pueden gestionarse desde el panel. [Alcance, controles y verificación](31-PORTAL-ADMINISTRACION.md).

La desactivación conserva los datos del usuario y revoca sesiones y cookies de recuerdo. La reactivación permite un nuevo inicio de sesión, sin restablecer las sesiones anteriores. El último administrador activo está protegido frente a desactivación o pérdida del rol, incluidas solicitudes concurrentes.

## Dependencias de lectura PDF local

La imagen backend incluye `poppler-utils`, Tesseract con idiomas español/inglés y PHP GD con PNG/JPEG. Tras actualizar esta función, ejecutar `docker compose up -d --build backend frontend`. En instalaciones nativas hay que instalar esos binarios y extensiones; la transcripción manual sigue disponible si faltan.

La lectura se ejecuta solo por acción del propietario, con tres solicitudes por minuto, límite combinado de procesos de 40 segundos y límite de 10 millones de píxeles. Los temporales se crean con permisos 0700 en el directorio temporal del sistema y se eliminan al terminar, sin conservar texto OCR completo en logs ni devolverlo al navegador. Para un despliegue futuro, mantener actualizados Poppler/Tesseract y aislar la ejecución de parsers con recursos limitados; la configuración Docker entregada sigue siendo local.

## Generación local de informes PDF

Los informes personales usan Dompdf y fuentes locales, con versiones fijadas en `backend/composer.lock`. Para actualizar Docker, ejecutar `docker compose up -d --build backend frontend`; en instalación nativa, `composer install` con el lock actualizado. DOM, mbstring y GD ya forman parte de la imagen backend. Esta vertical no añade migraciones ni servicios externos.

Los PDFs se generan en memoria por solicitud, sin almacenarlos como documentos. Los temporales privados se eliminan al finalizar y `storage/framework/cache/report-fonts` contiene únicamente caché de fuentes. La generación desactiva recursos remotos, PHP y JavaScript incrustados. [Alcance, límites y comprobaciones](33-INFORMES-PERSONALES.md).

## Copias de seguridad

La Vertical 8 añade pasos, cardio y sueño manuales mediante una migración aditiva. Docker ejecuta las migraciones pendientes al arrancar: `docker compose up -d --build backend frontend`. En instalación nativa, aplicar `php artisan migrate` antes de usar `/activity`. Los registros pertenecen a PostgreSQL; no requieren servicios ni secretos adicionales. El rollback de la migración elimina sus tres tablas y debe probarse únicamente sobre una base de pruebas vacía o prescindible.

Las copias/exportaciones administrativas de Fase 2 deben incluir las tablas propias de entrenamiento y nutrición, junto con `daily_step_logs`, `cardio_sessions` y `sleep_logs`, filtradas por propietario. El borrado de una cuenta elimina también esos registros por cascada. La UI sigue permitiendo únicamente operaciones individuales autorizadas; no se añade exportación o borrado de cuenta automático.

Respaldar BD y archivos de documentos conjuntamente; probar restauración periódicamente. Documentar política de retención, borrado y exportación. Nunca almacenar copias sin protección en repositorio.

## Entrega

La auditoría transversal se repite con `docker-compose.audit.yml`, proyecto **fitos-audit**, y los comandos de [cierre de Fase 2](27-CIERRE-FASE-2.md). Sus datos están en tmpfs, sin publicar puertos ni montar los volúmenes de la instalación habitual; es exclusivamente para pruebas. El navegador se conecta a la red del backend de auditoría. PostgreSQL PHPUnit usa `fitos_phase2_audit` y el comprobador de migraciones rechaza otras bases persistentes. Al terminar, retirar solo ese proyecto con `docker compose -p fitos-audit --env-file .env -f docker-compose.audit.yml down`.
Codex debe indicar comandos ejecutados, resultados, puertos, credenciales de desarrollo si son generadas localmente (nunca secretos reales), limitaciones y siguiente fase recomendada.

## Procedimiento local implementado (Fase 1)

La base PostgreSQL y `storage/app/private` deben respaldarse **como un conjunto consistente**, con el backend detenido durante la copia. La clave `APP_KEY` se conserva por separado en un gestor de secretos; no se incluye en Git ni en documentación. Sin ella las sesiones cifradas previas dejan de ser utilizables.

Para una instalación Docker, realizar `pg_dump` desde el contenedor `db` y copiar el volumen `private_documents` a una ubicación cifrada fuera del repositorio. En desarrollo nativo, usar `pg_dump` y una copia de `backend/storage/app/private` con permisos restringidos. No escribir un dump sin cifrar en una carpeta sincronizada o pública. No se ha implementado automatización de backups ni probado un simulacro de restauración en esta entrega.

Restauración: levantar una BD vacía con la misma versión mayor, restaurar el dump, restaurar los archivos conservando rutas relativas y permisos del proceso PHP, aplicar migraciones pendientes y comprobar con la cuenta propietaria las mediciones y descargas. Confirmar además que otra cuenta recibe 403. Ensayar con copias de prueba antes de depender de este procedimiento.

Retención local propuesta, sin automatización: 7 copias diarias y 4 semanales cifradas. Adaptarla a la necesidad real del propietario. Al borrar datos, las copias históricas pueden contenerlos hasta expirar; el borrado no afirma eliminación retroactiva de todos los backups.

Borrado de cuenta, administrativo y con confirmación explícita del titular: identificar el ID por email, eliminar primero todos sus archivos mediante `DocumentService::delete`, eliminar la fila de usuario (cascadas de perfil, mediciones y objetivos), y eliminar filas de `sessions` para ese `user_id`. Comprobar las descargas con la sesión anterior. No ejecutar este procedimiento sobre otra cuenta ni aplicar un borrado masivo. La UI de Fase 1 solo permite borrar registros individuales.

Exportación administrativa, también confirmada: exportar únicamente las filas del usuario en `users` (excluir contraseña y remember_token), `user_profiles`, `body_measurements`, `goals` y metadatos documentales; incluir los archivos privados propios. Entregar un archivo cifrado por canal privado. No existe un botón de exportación ni una API de cuenta para este procedimiento en Fase 1.

Producción sigue pendiente: servidor PHP/FPM y proxy, HTTPS, cookies Secure, orígenes exactos, gestión de secretos, backups y restauración ensayada, revisión de registro de cuentas, recuperación de contraseña y actualización de dependencias. Los contenedores locales no deben exponerse directamente a Internet.
