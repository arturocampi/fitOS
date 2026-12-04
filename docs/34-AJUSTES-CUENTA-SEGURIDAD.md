# Cuenta y seguridad desde Ajustes

Fecha: 03/12/2026.

## Uso

La navegación bajo el título reúne **Cuenta**, **Seguridad**, **Apariencia**, **Preferencias personales** y **Comidas importadas**. Solo se muestra el apartado seleccionado. En desktop se usa un menú horizontal con pestañas; las flechas izquierda/derecha, Inicio y Fin permiten recorrerlo con el teclado. La pestaña activa se identifica por color y subrayado. En la vista móvil/tablet (hasta 1024 px, como el menú lateral de la aplicación) las pestañas se ocultan y se utiliza un selector nativo **Apartado de ajustes**. Ambos controles conservan la misma selección y los borradores al cambiar el tamaño de pantalla.

Al alternar apartados se conservan los borradores y los mensajes de cada formulario. Los cambios siguen requiriendo su botón de guardado. La URL conserva la selección mediante `?section=account|security|appearance|preferences|meals`; al recargar se recupera el apartado y sus datos guardados. Los borradores no se persisten al recargar. Un valor desconocido muestra Cuenta. **Probar estilos** se encuentra en Apariencia.

**Ajustes → Cuenta** permite guardar el nombre y el correo. El nombre no necesita contraseña. Al editar el correo aparece un campo para confirmar la contraseña actual; el nuevo correo se aplica inmediatamente y pasa a ser el identificador de acceso. Se conserva la cuenta, sus permisos y todos sus registros. El correo se normaliza como en el registro y no puede estar ocupado por otra cuenta.

**Ajustes → Seguridad** permite indicar la contraseña actual, una nueva y su confirmación. La nueva debe ser diferente, tener al menos 12 caracteres con letras y números y no superar 72 bytes. Ambos formularios tienen controles de visibilidad de contraseña, estados independientes de carga, error y confirmación; los campos de contraseña se vacían tras cada envío. Los temas, las preferencias y el diseño responsive existentes se conservan.

## Sesiones y privacidad

El cambio de contraseña cierra las sesiones y accesos recordados anteriores. Renueva la sesión actual sin desconectar al usuario y conserva «mantener sesión iniciada» únicamente si este dispositivo presentaba una cookie de recuerdo válida. El nuevo token CSRF se recibe en la cookie habitual; el servicio API ya lo lee antes de cada escritura. Cambiar solo nombre o correo conserva las sesiones.

Las operaciones usan exclusivamente al propietario autenticado y activo, permiten únicamente campos validados y comprueban la contraseña sobre la fila bloqueada. Dos cambios simultáneos de contraseña no pueden usar ambos la anterior. La restricción única de correo y la gestión de su error mantienen atómica la actualización cuando dos cuentas solicitan la misma dirección.

Los dos endpoints comparten cinco solicitudes por minuto y usuario. Se mantienen CSRF, respuestas privadas sin caché y el hash de contraseñas existente. No se devuelven contraseñas ni tokens ni se añaden al almacenamiento del navegador. Los errores se presentan en español.

El cambio de correo elimina tokens de recuperación anteriores y reinicia su estado de verificación. Cambiar la contraseña también invalida sus tokens de recuperación. El correo se confirma mediante la contraseña actual, sin un servicio de envío de mensajes. La recuperación de contraseña por email sigue siendo una función futura.

## Contrato y despliegue

Se añaden `PATCH /api/v1/me/account` y `PATCH /api/v1/me/password`, ambos con respuesta `UserResource`. [Contrato completo](API.md#cuenta-y-contraseña).

No se añaden tablas, migraciones, dependencias ni servicios externos. La actualización Docker se realiza con `docker compose up -d --build --wait backend frontend`, conservando los volúmenes existentes. Las credenciales de las cuentas existentes solo cambian cuando su propietario confirma una operación.

## Verificación

Las pruebas usan SQLite en memoria y el proyecto PostgreSQL/navegador `fitos-audit`, separado de los datos personales. Cubren edición parcial, normalización, correo duplicado, atomicidad, validación de contraseñas, aislamiento, privilegios, cuentas desactivadas, frecuencia y tokens de recuperación. El navegador verifica CSRF, formularios, vaciado de secretos, nuevo acceso, revocación y recuperación mediante las cookies recordadas, además de solicitudes concurrentes.

Resultados: **177 pruebas y 1469 aserciones de backend por motor**, incluidas 23 pruebas específicas de cuenta; Pint pasa sobre 260 archivos. ESLint, TypeScript y las **24 pruebas unitarias frontend** pasan. Los **15 casos de navegador** ejecutados comprenden cuatro de cuenta/concurrencia en desktop y móvil, diez de regresión de preferencias, unidades, autenticación, recuerdo y temas en ambos tamaños, y uno del portal administrativo en desktop. Las pruebas de navegador usan Chromium y datos sintéticos.

## Activación local

La reorganización en pestañas se verificó con **20 casos de navegador** en desktop/móvil: dos de navegación por teclado, borradores, recarga, tamaños de 320/768/1440 px y temas; dieciocho de regresión de cuenta/concurrencia, actividad, fechas/comidas, unidades imperiales, Fase 1, informes, laboratorio y apariencia. ESLint, TypeScript, las 24 pruebas unitarias frontend y el build pasan. Se revisaron las capturas del menú en desktop claro y móvil oscuro. Las verificaciones usan el entorno aislado de auditoría.

Se reconstruyeron las imágenes y se activaron con `docker compose up -d --no-build --wait backend frontend`. Backend, frontend y PostgreSQL quedaron saludables. `/settings`, `/up` y la configuración pública respondieron 200; las nuevas rutas rechazaron solicitudes sin sesión con 401. Los recuentos de usuarios, mediciones, documentos, entrenamientos, ingestas y pasos coincidieron antes y después. Se retiró únicamente el proyecto de auditoría al terminar.

Para el menú horizontal se reconstruyó y activó únicamente el frontend con `docker compose up -d --no-build --wait frontend`. Los tres servicios quedaron saludables y el enlace directo `/settings?section=appearance` respondió 200. Los recuentos persistentes se conservaron y se retiró el proyecto de auditoría.

La adaptación posterior a móvil sustituye las pestañas por un selector hasta 1024 px. Se verificaron ocho casos de navegador: cuenta/contraseña, preferencias/comidas, navegación y temas, en desktop y móvil. La navegación comprueba 320, 768, 1024, 1025 y 1440 px, el límite de cambio de control, ausencia del menú horizontal en móvil, conservación de selección/borradores, recarga y ausencia de desbordamiento. ESLint, TypeScript y el build pasan; se revisó visualmente la captura móvil. Se reconstruyó y activó el frontend, con los tres servicios saludables y `/settings?section=appearance` y `/up` respondiendo 200. Se retiró el proyecto de auditoría al terminar.
