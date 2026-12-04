# Decisiones de Fase 1

Fecha: 2026-11-08. Alcance: exclusivamente Fase 1. Se conservaron las especificaciones iniciales. El directorio recibido no tenía código ni `.git`; no se creó un commit ni un remoto.

## Dependencias y ejecución

- Laravel **13.40.0**, Sanctum **4.3.3**, PHP **>=8.3**, PostgreSQL **16**. Versiones efectivamente resueltas en `backend/composer.lock`; compatibilidad comprobada por Composer y tests sobre PostgreSQL.
- Nuxt **3.21.11**, Nuxt UI **2.22.3**, Vue 3, TypeScript estricto, Tailwind 3 y ECharts 6 con módulos seleccionados. UI 2 encaja con Nuxt 3 y aporta Tailwind. Node 22. Lockfile npm incluido. No se migra a Nuxt 4 fuera del alcance solicitado.
- Se consultaron las fuentes oficiales de [Sanctum](https://laravel.com/framework/docs/12.x/sanctum), [Nuxt 3](https://nuxt.com/docs/3.x/getting-started/installation) y [Nuxt UI 2](https://ui2.nuxt.com/getting-started/installation); la compatibilidad final se validó contra los paquetes instalados, no solo contra documentación.
- SPA Nuxt (`ssr: false`) servida por Nitro. Laravel API independiente. No hay SEO que justifique SSR de datos privados. Iconos y fuentes locales, proveedor remoto de iconos desactivado. No hay servicios de pago, telemetría de producto ni integraciones externas.
- Docker Compose contiene solo PostgreSQL, backend y frontend. Volúmenes para BD y documentos; credenciales generadas localmente. Servicios del host enlazados a loopback. Contenedores de aplicación sin root. PHP built-in exclusivamente para desarrollo local.
- No se instaló Laravel Boost ni se mantienen instrucciones del scaffold que obliguen a instalar herramientas de agente: no son necesarias para el producto. La regla del usuario de evitar dependencias innecesarias prevalece. Se aplicó la guía Sites en modalidad local, sin crear ni publicar un Site.

## Sesión y autorización

Sanctum para SPA, guard `web`, sesiones en PostgreSQL, regeneración al autenticarse e invalidación al cerrar sesión. Sesiones cifradas en BD. Cookie HttpOnly y SameSite=Lax. CSRF inicializado con `/sanctum/csrf-cookie`, cabecera `X-XSRF-TOKEN` para cada escritura. No se emiten tokens personales. CORS acepta únicamente el frontend configurado y credenciales. `Secure=false` solo para HTTP local; producción requiere HTTPS y `Secure=true`.

Registro/login limitados por IP y por email+IP. Ambos conservan los mismos límites, pero sus claves están separadas por nombre de ruta para que registros legítimos no agoten el cupo de inicio de sesión ni viceversa. Subidas limitadas por usuario. Policies de propietario para detalle, edición, borrado y descarga. Listados y comparación se consultan desde relaciones del usuario. Un identificador ajeno da 403 en recursos ligados por ruta y 404 en comparación; vínculos ajenos dan 422 sin detalles del propietario. JSON privado lleva `Cache-Control: private, no-store` y `nosniff`. Los errores de validación se traducen al español.

La sesión ordinaria usa cookie de navegador (`SESSION_EXPIRE_ON_CLOSE=true`). `remember=true` añade el recaller persistente de Laravel; se verificó recuperando autenticación después de eliminar la cookie de sesión. Registro e inicio de sesión tienen, cada uno, un límite de 20 solicitudes/minuto por IP para admitir varios usuarios tras NAT, conservando el límite estricto de 5/minuto por email+IP.

## Entrenamiento, nutrición y preferencias (Fase 2)

Los ejercicios son privados y contienen nombre, músculo principal, equipo, instrucciones y estado. Zona y músculos secundarios se eliminaron mediante migración reversible por decisión de producto. Músculo/equipo se eligen con tarjetas visuales; la API conserva taxonomías validadas. Un ejercicio referenciado por una rutina no puede borrarse físicamente.

Una rutina se modela como plan → días ordenados → ejercicios planificados ordenados. Series, rango de repeticiones, carga externa, descanso y RIR/RPE pertenecen a la prescripción, no al ejercicio global. Reordenar exige la secuencia completa propia y se ejecuta en transacción. Archivar/activar no modifica otros planes. No hay recomendación ni aumento automático de carga.

Una sesión real puede partir de un día o estar vacía. Al iniciarla se copian nombres, taxonomía y prescripción en `workout_exercises`; las referencias originales son opcionales y usan `nullOnDelete`. Las series objetivo se materializan como filas vacías, no como cargas o repeticiones supuestamente realizadas. Editar rutinas o ejercicios no reescribe el historial.

Sesiones, ejercicios libres y altas de series reciben UUID del cliente con índices únicos en su ámbito. Un reintento obtiene el recurso existente, evitando duplicados por doble clic o respuesta perdida. Completar y cancelar son acciones explícitas; no se infieren por salir de la página. Una sesión cerrada queda bloqueada y solo se reabre con confirmación explícita. Completar exige al menos una serie marcada como realizada y cada serie realizada exige repeticiones.

`load_kg` es carga externa: `null` es ausencia de dato y `0` es un valor explícito. RIR y RPE son mutuamente excluyentes por serie. El frontend muestra confirmación visible tras cada guardado y mantiene los borradores locales hasta recibir la respuesta; la sincronización inicial termina antes de habilitar la edición para no sobrescribir campos recién escritos.

La analítica de entrenamiento se calcula en lectura sobre sesiones completadas; no se añaden tablas de caché ni columnas derivadas. El volumen externo incluye exclusivamente series `working` realizadas con carga y repeticiones conocidas. `null` indica volumen desconocido y no equivale a cero; tampoco se suma el peso corporal. Los puntos desconocidos se conservan como huecos y no se interpolan.

Mayor carga y mejor serie por volumen son registros observados. El 1RM es una estimación Epley (`carga × (1 + reps / 30)`) limitada a carga positiva y 1–10 repeticiones. La interfaz y API lo etiquetan como `estimated`; no se presenta como levantamiento real, objetivo ni siguiente carga. Las consultas respetan propietario, ejercicio propio, intervalo local y la zona horaria del perfil.

La API conserva kg/cm canónicos. `unit_system=imperial` convierte entradas y presentación en frontend (lb/in) sin duplicar columnas ni alterar históricos. Altura, fecha de nacimiento y sexo al nacer son opcionales; el peso permanece como medición fechada, no como atributo de perfil.

Los alimentos y sus raciones son bibliotecas privadas, sin catálogo global, seeds ni consultas externas. Los nutrientes se guardan por 100 g con `null` real para datos desconocidos; cero sigue siendo un valor explícito. Una ficha se marca incompleta si falta energía, proteína, carbohidratos, grasa o fibra. Las raciones solo almacenan nombre y gramos: sus nutrientes se escalan en lectura para que una edición del alimento se refleje sin datos derivados desincronizados.

La energía introducida por el usuario es el valor declarado y nunca se reemplaza. Si proteína, carbohidratos, grasa y fibra son conocidas, se muestra aparte la estimación `4P + 4C + 9G + 2F` y la diferencia respecto a la declarada. La estimación desaparece si falta una entrada y siempre se identifica como tal. Esta biblioteca no crea objetivos, ingestas, recomendaciones ni estimaciones de gasto.

Una comida reutilizable guarda alimentos propios ordenados, gramos efectivos y una referencia opcional a la ración usada para facilitar la entrada. Cambiar o borrar esa ración no altera los gramos; borrarla deja la referencia a null. Un alimento referenciado no se puede borrar hasta retirarlo de las comidas. Los totales se calculan desde la ficha actual: si cualquier ítem desconoce un nutriente, ese total es null y se marca incompleto, mientras un cero real sí se suma. Esta actualización dinámica es deliberada para plantillas.

El diario nutricional separa la fuente editable del hecho histórico. Cada ingesta copia nombre, marca y los cinco valores por 100 g del alimento; conserva referencias opcionales con `nullOnDelete`, pero sus cálculos usan exclusivamente el snapshot. Registrar una comida copia todos sus ítems en una transacción. El UUID generado por el cliente hace idempotente el alta sin confundir dos ingestas legítimas.

Los objetivos nutricionales tienen intervalos propios y no amplían los objetivos corporales de `goals`: son conceptos y contratos distintos. Sus fechas son inclusivas y no se solapan por usuario; todos los nutrientes son opcionales entre sí, pero se exige al menos uno. Cero es conocido, mientras `null` significa que no hay objetivo. El resumen diario usa los límites civiles de la zona del perfil, incluidos cambios de horario, y diferencia consumido menos objetivo sin interpretar el resultado como déficit, exceso o consejo.

Un nutriente diario solo tiene total cuando todos los ítems lo conocen. La incompletitud no se sustituye por cero ni por una suma parcial presentada como completa. Editar gramos recalcula desde el snapshot; editar metadatos de la ingesta no modifica sus ítems. Eliminar el último ítem exige borrar la ingesta completa para mantener un recurso coherente. Todas estas acciones son explícitas y la interfaz confirma las ediciones destructivas o históricas.

## Importación MyFitnessPal por CSV

El usuario autorizó importar desde MyFitnessPal hacia FitOS y eligió CSV al no disponer de credenciales de partner. La API oficial requiere ese acceso y el portal no acepta nuevas solicitudes, según la revisión del 2026-11-10. La implementación no necesita OAuth, secretos ni llamadas externas. El importador está en Importar, junto a los informes, y requiere previsualización y confirmación explícita.

Los archivos reales recibidos contienen fechas y totales por comida. Se creó `nutrition_meal_summaries` para conservar esas cantidades directamente, evitando convertirlas en falsos alimentos por 100 g o asignarles gramos. Se integran en los totales diarios con la misma semántica de nulos y ceros. No se importan micronutrientes, otros perímetros ni ejercicios en este incremento.

Los pesos importados usan `measured_on` como fecha original y `time_precision: date`. `measured_at` conserva un anclaje interno de inicio del día en la zona elegida al importar para compatibilidad con las consultas existentes; no se muestra como hora observada. Los filtros consultan la fecha original aunque cambie la zona del perfil. La edición conserva fecha y procedencia; los gráficos identifican la precisión diaria.

La previsualización no crea filas ni almacena CSV. Su token cifrado y autenticado liga usuario, hashes de archivos, unidad y zona por 30 minutos. La confirmación vuelve a validar, bloquea la fila del usuario para serializar importaciones y crea solo datos nuevos en una transacción. Las claves únicas por usuario y fecha/comida evitan duplicados incluso entre exportaciones solapadas. Se omiten cambios conflictivos en vez de sobrescribirlos; su sustitución requiere eliminar explícitamente el registro previo. Los CSV personales de la raíz quedan ignorados por Git y no se convierten en fixtures ni se incorporan a imágenes Docker.

## Datos, fechas y cálculos

BIGINT coherente en todas las tablas; métricas `numeric(9,2)`. Campos ausentes permanecen nulos. Se exige al menos una métrica al crear o editar una medición. Límites: peso/masas/perímetros/nivel >0 y <=1000; grasa 0–100; metabolismo basal >0 y <=15000; altura >0 y <=300. Son límites de entrada, no clasificación médica.

Para lecturas con hora conocida, `measured_at` recibe ISO 8601 con zona explícita, desde 1900 y sin fechas futuras. Se normaliza a UTC y la conexión PostgreSQL fuerza UTC (comprobado con una lectura a las 00:30 de Madrid). En ellas `measurement_date` se deriva en la zona actual del perfil: cambiar la zona modifica su presentación local, no el instante guardado. Las lecturas conocidas solo por día usan `measured_on`, su fecha original permanece estable y el formulario corporal no pide hora. La revisión PDF convierte la hora del perfil, no la del navegador, y rechaza horas inexistentes del cambio de horario. En horas repetidas de otoño usa el instante que resuelve el algoritmo; la API permite desambiguarlo enviando el offset explícito.

Dashboard y comparador usan métricas tipadas `{value, unit, kind}`: `observed`, `derived`, `estimated`. Los valores reportados nunca se sustituyen por cálculos. Masa grasa y masa libre de grasa estimadas solo cuando faltan los valores reportados y existen sus entradas. IMC usa la altura actual del perfil; no hay historial de altura en esta fase. `observed` significa valor registrado, no certeza clínica de una medición de bioimpedancia.

El dashboard muestra la última medición completa del intervalo y diferencias contra la anterior de ese intervalo. Un campo ausente en esa lectura sigue ausente. Series cronológicas con orden estable `(measured_at,id)`, puntos visibles y sin conectar nulos. La tabla del gráfico es una alternativa accesible. Los filtros de 6/12 meses representan ventanas de 183/365 días. La API no agrega ni inventa valores intermedios; el gráfico no modela evolución entre lecturas.

Comparación: B−A, relativo solo con A distinto de cero, porcentaje corporal en puntos porcentuales. Metas: última lectura **registrada** de la métrica desde su fecha de inicio local; no usan estimaciones de otras columnas. Barras limitadas a 0–100 y progreso textual sin limitar. Inicio=destino produce 100 si coincide con la lectura y 0 en otro caso; sin lectura produce null. Nunca se cambia automáticamente el estado ni el objetivo.

## Documentos

Disco privado `storage/app/private`, sin symlink público ni URL física expuesta. Nombre interno aleatorio, nombre visible saneado, MIME inspeccionado, extensión permitida y hash SHA-256. Por defecto 10 MB por archivo y 500 MB por usuario, configurables en backend; PHP limita además la petición. El texto de la interfaz informa el límite predeterminado. Cuota serializada mediante bloqueo de usuario en PostgreSQL.

Descarga siempre como adjunto `application/octet-stream`, con `nosniff`, sin caché y CSP restrictiva. No se muestra contenido activo dentro de la aplicación. No hay antivirus integrado: MIME y tamaño no certifican que un PDF sea inocuo.

La auditoría formal detectó que el disco `local` conservaba `serve: true` del scaffold y registraba rutas firmadas genéricas `GET/PUT /storage/{path}` sobre el mismo árbol privado. La aplicación no generaba esas firmas, pero se eliminó ese canal innecesario con `serve: false`; una prueba de regresión exige que ambas rutas permanezcan ausentes. La única descarga de documentos es el endpoint autenticado y autorizado de FitOS.

Subida crea `review_required`. El usuario puede descargar, crear una medición manual o seleccionar una existente y confirmar. Solo entonces se marca `completed`. En el flujo manual, crear la medición y confirmar el documento son dos acciones explícitas: si cancela la segunda, la medición permanece en el histórico y puede vincularse después. Fase 1 se entregó sin OCR. La ampliación autorizada del 2026-11-10 añade lectura local de la plantilla Arboleaf, como se describe a continuación. Si se borra una medición, el documento queda desvinculado y vuelve a `review_required`. Borrar un documento elimina su archivo y metadatos, no la medición.

El PDF de ejemplo contiene imágenes de un informe español Arboleaf. Se implementó una extracción acotada a esa plantilla mediante Poppler, PHP GD y Tesseract (spa+eng), sin servicios externos. Se extrae la imagen de la primera página, validando dimensiones y proporciones; reconocer anclas antes de interpretar las celdas evita presentar un parser genérico ficticio. Los procesos usan argumentos sin shell, límites de tiempo (40 segundos combinados), un máximo de 10 millones de píxeles y temporales privados que se eliminan incluso ante errores.

Se conserva la evidencia numérica en el borrador de revisión, sin texto completo ni datos de identidad del informe. No se asignan porcentajes de confianza inventados. Números ambiguos o unidades incompatibles permanecen vacíos: en concreto, los litros de agua no se convierten en kg. Masa libre de grasa (LBM) y músculo esquelético se leen desde sus celdas propias, sin confundirlas con masa magra blanda. Todos los campos son revisables antes de guardar y no se importan recomendaciones ni datos de perfil.

El token de revisión caduca a los 30 minutos y liga propósito, usuario, documento, hash y zona. Tras la confirmación explícita se valida la entrada y se crean la medición y el vínculo de forma transaccional. Se serializa por usuario para evitar duplicados al reintentar o subir otra copia idéntica. Las coincidencias de instante y valores permiten reutilizar registros propios; los conflictos devuelven 422 y requieren revisión manual, sin sobrescritura. El origen es `report`, porque Arboleaf no es la marca InBody. El archivo personal original no se incorpora a fixtures ni a imágenes Docker.

## Ajustes de históricos y diario (2026-11-10)

Se añadió scroll vertical limitado a 58dvh, encabezados fijos y foco de teclado en el histórico de Mi cuerpo y en la previsualización CSV, manteniendo su paginación. El registro corporal pide fecha sin hora. `measured_on` ya existía en el esquema y ahora se admite para altas/ediciones manuales; los instantes conocidos se conservan si solo cambian métricas. El API antiguo con `measured_at` sigue siendo compatible.

El importador CSV utiliza la unidad guardada en el perfil y la determina en backend. La unidad de clientes antiguos no puede anular esa preferencia. El token de previsualización sigue invalidándose si cambian unidades o zona.

Se identificó que vincular manualmente un PDF a una medición no copiaba sus campos. La lectura permite ahora, con confirmación específica, completar los campos nulos del registro vinculado. Se preservan datos previos, fecha, notas y procedencia; los conflictos no se sobrescriben. Los informes se pueden abrir desde Mi cuerpo y se muestra músculo esquelético junto al peso y grasa.

El diario agrupa las flechas antes de la fecha y coloca Gráfico a su derecha. El diálogo nativo conserva foco/teclado y muestra kcal registradas por tipo de comida mediante ECharts y tabla alternativa, incluyendo resúmenes CSV. Los nutrientes desconocidos se mantienen como huecos; las kcal no se recalculan a partir de macros.

## Preferencias y navegación (2026-11-10)

`date_format` se guarda por usuario con dos valores cerrados, DD/MM/YYYY y MM/DD/YYYY, inicialmente el primero. Todas las fechas de la interfaz pasan por un servicio común: formularios, listados, detalles, comparaciones, objetivos, CSV, revisión PDF, ejes y tooltips. El contrato y almacenamiento siguen usando ISO. Un selector reutilizable permite escribir el formato elegido y abrir el calendario nativo; los instantes conservan la zona del perfil y los días civiles no se desplazan al cambiar de zona. La vista previa de Ajustes usa el formato que se está editando y el resto de la aplicación solo cambia al confirmar.

Los nombres personalizados de comidas CSV son un mapa en el perfil del propietario. Se validan contra nombres que haya importado; vacío/null recupera el original. El Resource del diario aplica el alias y expone también el nombre original. No se renombran filas históricas ni claves de importación. El gráfico y la previsualización usan los nombres visibles; dos comidas con nombres distintos no se confunden bajo el tipo genérico «Otra».

El gráfico del diario pasa a barras apiladas por proteína (azul), carbohidratos (amarillo) y grasa (rosa), con leyenda y tabla alternativa de gramos/kcal. Los segmentos son energía estimada, 4P + 4C + 9G, sin asignar fibra a ninguno de los tres macros solicitados. Se declara su carácter estimado y se conserva por separado la energía registrada: no se redistribuyen las kcal declaradas ni se inventan nutrientes. Si falta un macro, su segmento se omite y se avisa de la barra parcial; cero conocido permanece como cero.

«Custom» usa los límites inclusivos `from`/`to` existentes del dashboard. Abrirlo parte de los últimos 30 días; editar sus campos requiere Aplicar período. La navegación reúne CSV y PDF en Importar, inmediatamente antes de Ajustes. `/body/documents` conserva compatibilidad como alias de la misma página accesible desde `/imports`; los recursos API de documentos y sus permisos se mantienen. Las migas se calculan desde el menú y marcan la página actual. El favicon y la marca usan el mismo SVG local. Detalle enfoca y desplaza al panel respetando la preferencia de movimiento reducido.

## Actividad manual (Vertical 8)

Pasos, cardio y sueño son recursos privados separados. Los pasos tienen fecha civil estable y clave única por usuario/día. Cardio usa inicio + duración; sueño usa inicio/fin y deriva duración real en lectura, incluyendo DST. Cardio se asigna al día de inicio, sueño al de fin en la zona del perfil. No se fraccionan períodos ni se infiere gasto. Los rangos de validación son límites de entrada, no recomendaciones sanitarias.

La escritura usa transacciones y bloqueo del propietario. Un UUID por alta de cardio/sueño permite reintentos sin sobrescribir ni duplicar. Las Policies protegen todos los recursos y las consultas parten de relaciones del usuario. Las fechas se mantienen ISO en API; la UI usa sus preferencias y convierte km/millas. Editar notas no pierde segundos ni cambia instantes originales.

El resumen se limita a 366 días y conserva ausencias null frente a ceros conocidos. Las medias solo incluyen días registrados. Los períodos de sueño que terminan el mismo día se suman, incluidas siestas y posibles solapamientos; se explica esta semántica en pantalla. El gráfico no conecta huecos y tiene tabla accesible. No hay nuevas dependencias, conexión de wearables ni importaciones automáticas.

## Cierre transversal de Fase 2

La auditoría local del 2026-11-10 supera los 25 criterios de Fase 2 y conserva la regresión de Fase 1. Se añade un entorno Docker efímero sin puertos publicados ni volúmenes personales, con cuatro workers PHP para comprobar peticiones simultáneas. Se verifican 127 pruebas de backend por motor, 24 unitarias frontend, 30 E2E y trece migraciones reversibles individualmente en SQLite/PostgreSQL.

Se corrige normalización UTC de entrenamientos con desfase explícito. Las mutaciones de sesiones releen su estado bajo bloqueo y sus UUID no se reasignan. Diario y objetivos nutricionales serializan las comprobaciones que podrían competir; las posiciones anidadas se protegen con bloqueo del padre. Las migas tienen un solo indicador de página actual. Se conserva el historial almacenado y no se introducen servicios, dependencias ni cambios automáticos de objetivos.

Rendimiento: se verifica que cinco listados/analíticas mantengan acotado el número de consultas al aumentar los padres de uno a nueve. No se considera un benchmark de carga. El resultado completo y sus límites están en [27-CIERRE-FASE-2.md](27-CIERRE-FASE-2.md); queda preparada la base para definir Fase 3.

## Informes personales locales (Fase 3 · Vertical 1, 2026-11-11)

Se añade un informe semanal, mensual o personalizado que reutiliza las reglas existentes de cuerpo, entrenamiento completado, diario y actividad. La cobertura y los denominadores acompañan a los valores; las ausencias no se convierten en cero. Las fechas y unidades siguen las preferencias de la instantánea. La descarga vuelve a calcular el contenido y compara su huella con la vista previa para detectar cambios.

Se elige Dompdf con fuentes locales para producir un PDF real sin servicios externos. Recursos remotos, PHP y JavaScript incrustados permanecen desactivados; las entradas se escapan. No se añaden tablas ni PDFs permanentes. Las consultas se acotan a 92 días y 5000 registros relacionados, con lectura repetible en PostgreSQL y aislamiento por propietario, también para administradores. [Implementación y evidencia](33-INFORMES-PERSONALES.md).

## Edición de cuenta y seguridad (2026-12-03)

Ajustes incorpora nombre, correo y contraseña mediante operaciones propias autenticadas. Cambiar el correo exige la contraseña actual y se aplica inmediatamente, sin envío de emails. Cambiar la contraseña conserva la sesión actual, renueva su identificador/CSRF y revoca las demás sesiones y cookies recordadas. Solo se conserva el recuerdo del dispositivo que presenta una cookie válida.

Se reutilizan los requisitos del registro y se validan las credenciales sobre la fila bloqueada. Los conflictos concurrentes de correo se convierten en validaciones después del rollback. Las preferencias y permisos se conservan; no se añaden migraciones ni servicios. [Contrato y evidencia](34-AJUSTES-CUENTA-SEGURIDAD.md).

## Límites y siguientes pasos actuales

- Docker Compose se construyó y arrancó el 2026-11-09 con PostgreSQL, backend y frontend saludables. Un reinicio simultáneo reveló que el backend podía intentar migrar mientras PostgreSQL arrancaba; `docker/start.sh` ahora reintenta durante un máximo de 60 segundos. Se repitió `docker compose restart`: los tres servicios volvieron a estar saludables y los recuentos persistieron.
- La API del dashboard devuelve toda la serie del intervalo; en volúmenes grandes haría falta agregación documentada. El selector de vínculo carga las páginas de mediciones del usuario. Se eligió simplicidad para el uso personal inicial.
- No hay correo de recuperación/verificación, exportación de cuenta ni borrado de cuenta desde la UI. El procedimiento administrativo está en operaciones. No se afirma cumplimiento legal ni certificación WCAG; las pruebas cubren viewport móvil, navegación básica por teclado y semántica de formularios, no una auditoría completa.
- No hay servidor productivo, TLS, antivirus, backups automatizados ni OCR genérico para otros patrones. La auditoría formal de Fase 1 quedó superada el 2026-11-09. Posteriormente se aprobó Fase 2 y se añadieron verticales e importaciones autorizadas; sus decisiones y evidencias están en la documentación específica.

## Migraciones concurrentes en Vercel

El runtime de contenedores puede arrancar varias instancias a la vez. El backend serializa las migraciones PostgreSQL con un advisory lock adquirido por una conexión directa `DATABASE_URL_UNPOOLED`; así evita colisiones DDL durante el primer arranque. Las peticiones normales usan la URL agrupada `DATABASE_URL`. El bloqueo se libera aunque falle una migración.
