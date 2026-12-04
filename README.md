# FitOS

Aplicación privada para registrar composición corporal, comparar mediciones, seguir objetivos, revisar informes y construir rutinas. Backend Laravel 13 / PHP 8.3+, PostgreSQL 16 y frontend Nuxt 3 / Vue / TypeScript / Nuxt UI / Tailwind / ECharts. Idioma español, unidades métricas o imperiales y zona horaria configurable.

Las Fases 1 y 2 están implementadas y han superado su cierre local. Fase 2 incluye las ocho verticales: biblioteca de ejercicios, rutinas, ejecución real, analítica de entrenamiento, alimentos/raciones, comidas reutilizables, diario nutricional con objetivos y actividad manual. El cierre transversal quedó validado con 127 pruebas de backend por motor, 24 unitarias frontend y 30 casos de navegador. Consulta [la verificación de Fase 1](docs/VERIFICACION-FASE-1.md), [el cierre de Fase 2](docs/27-CIERRE-FASE-2.md) y [sus criterios de aceptación](docs/26-CRITERIOS-ACEPTACION-FASE-2.md). La Fase 3 está iniciada con la [primera vertical de informes personales](docs/33-INFORMES-PERSONALES.md); producción requiere el trabajo separado descrito en operaciones.

## Funcionalidades

- Registro, inicio y cierre de sesión mediante cookies Sanctum y CSRF; opción real de mantener la sesión iniciada y control para mostrar la contraseña; sin tokens en localStorage.
- Perfil con altura, fecha de nacimiento y sexo al nacer opcionales, zona horaria, unidades métricas/imperiales y formato DD/MM/YYYY o MM/DD/YYYY aplicado a fechas, selectores y gráficos. El peso permanece en mediciones fechadas.
- Mediciones con fecha sin pedir hora, campos opcionales, edición/borrado confirmados e histórico paginado con scroll limitado a la pantalla. Los informes vinculados se pueden revisar desde la propia medición.
- Dashboard con datos persistidos, períodos predefinidos y Custom desde/hasta, diferencias, gráfico accesible con tabla alternativa y comparación A/B en puntos porcentuales cuando corresponde.
- Objetivos crecientes o decrecientes, progreso sin divisiones por cero y sobrecumplimiento visible. El estado solo cambia por acción explícita.
- PDF/JPG/PNG privados con cuota y descarga autorizada. Los PDF de composición corporal con la plantilla Arboleaf compatible se leen mediante OCR local y preparan una medición editable; toda importación exige revisión y confirmación. Se conserva la transcripción manual para otros formatos.
- Biblioteca privada de ejercicios con tarjetas visuales de grupo principal/equipo, instrucciones, filtros, archivo/reactivación y borrado confirmado.
- Rutinas privadas con días ordenados y objetivos por ejercicio: series, rango de repeticiones, carga, descanso y RIR/RPE. No hay incrementos automáticos.
- Entrenamientos libres o iniciados desde una rutina, con snapshot histórico, series realmente realizadas, carga/repeticiones/RIR/RPE/descanso, guardado visible e historial. Completar, cancelar y reabrir son acciones confirmadas.
- Progreso de entrenamiento con volumen externo, carga máxima, mejor serie y 1RM Epley claramente estimado; filtros por período/ejercicio, gráfico con tabla accesible y sin recomendaciones automáticas.
- Biblioteca nutricional privada con valores opcionales por 100 g, búsqueda, fichas completas/incompletas y raciones reutilizables recalculadas desde el alimento actual. La energía declarada se conserva y cualquier cálculo por macros se etiqueta como estimación.
- Comidas reutilizables privadas con alimentos/raciones propios, gramos y orden editables, previsualización antes de guardar y totales que distinguen datos desconocidos de ceros reales.
- Diario nutricional por fecha local con ingestas desde alimentos o comidas, snapshots históricos, edición confirmada de gramos y objetivos opcionales por períodos no solapados. Incluye un popup con colores por proteína, carbohidratos y grasas, energía estimada por macro y tabla de gramos/kcal registradas. La comparación es descriptiva y no prescribe dieta, déficit ni gasto.
- Importación manual de CSV de MyFitnessPal desde Importar, junto a las subidas de informes: pesos en kg/lb y resúmenes nutricionales por comida, con previsualización, confirmación, detección de duplicados y preservación de registros existentes. Los nombres de comidas importadas pueden personalizarse en Ajustes. No necesita credenciales de MyFitnessPal.
- Aislamiento multiusuario, pantallas responsive y estados de carga, vacío y error. En móvil y tablet (hasta 1024 px), la navegación se abre con el botón de menú; en desktop permanece fija. Formularios y tarjetas se reorganizan, y las tablas amplias conservan su propio scroll. No se siembran usuarios ni mediciones. [Diseño responsive y comprobaciones](docs/28-DISENO-RESPONSIVE.md).
- Actividad manual con pasos diarios, cardio completado y sueño. Edición/borrado confirmados, históricos paginados, filtros y gráficos con huecos para días sin datos. Distancia en km/millas, duración real del sueño al cruzar medianoche/cambios de horario y resumen por días registrados. Sin sincronizaciones simuladas ni gasto energético estimado.

## Inicio con Docker

Requisitos: Docker Engine/Desktop y Docker Compose v2. Puertos locales 3000 y 8000 libres. PostgreSQL no se expone al host.

```bash
./scripts/setup.sh
docker compose up --build -d
docker compose ps
```

Abre **http://localhost:3000** y crea una cuenta. API en `http://localhost:8000/api/v1`; healthcheck `/up`. No hay credenciales predefinidas. `setup.sh` genera clave y contraseña aleatorias en `.env` (permisos 600, ignorado); si ya existe lo conserva. El backend migra al arrancar. Los datos y documentos persisten en volúmenes.

```bash
docker compose logs --tail=100 backend frontend
docker compose stop
docker compose start
```

`docker compose down` conserva volúmenes; **no uses `down -v` con datos que quieras conservar**. No regeneres `APP_KEY` en una instalación con datos. Para cambiar puertos, ajusta también `APP_URL`, `FRONTEND_URL` y `SANCTUM_STATEFUL_DOMAINS` en `.env`. Usa `localhost` para ambos servicios; no mezcles `localhost` y `127.0.0.1` en el navegador.

Los contenedores sirven un entorno **local**, enlazado a loopback. El servidor PHP de desarrollo no es una configuración de producción. Véanse [decisiones](docs/DECISIONES.md) y [operaciones](docs/12-OPERACIONES.md).

## Importar desde MyFitnessPal

En **Importar → MyFitnessPal · archivos CSV**, selecciona los archivos de medidas y nutrición de tu exportación Premium y pulsa **Previsualizar importación**. El peso usa la unidad guardada en tus ajustes: kg en métricas o lb en imperiales. Revisa las páginas de datos, con scroll limitado a la pantalla, y confirma que pertenecen a tu cuenta antes de guardar. Puedes seleccionar también el CSV de ejercicios: se identificará como omitido, porque este importador cubre únicamente peso y nutrición.

Los pesos aparecen en Mi cuerpo y los resúmenes de comidas en el Diario nutricional, en la fecha del CSV. Los resúmenes conservan los totales exportados: no contienen alimentos individuales, gramos ni horas. Las filas duplicadas o en conflicto se omiten sin reemplazar lo existente. Para sustituir un resumen corregido, elimina primero el anterior desde el diario y vuelve a importar. Consulta el [alcance y verificación del importador](docs/21-IMPORTACION-MYFITNESSPAL-CSV.md).

## Leer un PDF de composición corporal

En **Importar**, sube el PDF, pulsa **Revisar → Leer PDF y preparar medición**, contrasta fecha, unidades y valores con el informe y confirma la importación. El formato implementado es el informe español de Arboleaf exportado como imagen dentro del PDF; otros patrones requieren transcripción manual. El documento queda vinculado a la medición en una transacción y los reintentos no crean duplicados.

El procesamiento es local con Poppler, Tesseract y PHP GD, incluidos en Docker. El agua expresada en litros se deja sin importar a kg. No se importan recomendaciones, diagnósticos ni objetivos del informe. [Alcance y verificación de la lectura PDF](docs/22-IMPORTACION-PDF-COMPOSICION.md).

Si habías vinculado el PDF a un peso sin importar sus datos, abre **Revisar informe** desde Mi cuerpo, lee el PDF y confirma completar los campos vacíos de la medición vinculada. Se conserva su fecha, peso y demás valores existentes; no se crea otra medición. [Ajustes de históricos, informes y gráfico del diario](docs/23-AJUSTES-HISTORICOS-DIARIO.md).

En **Ajustes → Preferencias personales** puedes elegir el formato de todas las fechas y personalizar los nombres de comidas importadas. Deja un nombre vacío para recuperar el del CSV. [Preferencias, navegación y gráfico por macros](docs/24-PREFERENCIAS-FECHAS-NAVEGACION.md).

En **Ajustes → Apariencia → Probar estilos** puedes comparar cuatro diseños con datos de ejemplo, cambiar la densidad y simular una anchura móvil. Las pruebas afectan solo al laboratorio y puedes guardar la dirección para recuperar una combinación. [Laboratorio de estilos](docs/29-LABORATORIO-ESTILOS.md).

El botón de sol/luna de la cabecera permite alternar toda la app entre **FitOS actual (oscuro)** y **Claro esencial (claro)**. También está en **Ajustes → Apariencia**. La preferencia se guarda por cuenta y se recupera al iniciar sesión en otro navegador. [Temas de usuario](docs/30-TEMAS-USUARIO.md).

La navegación de **Ajustes** organiza la configuración en Cuenta, Seguridad, Apariencia, Preferencias personales y Comidas importadas: pestañas horizontales en desktop y un selector compacto en móvil/tablet (hasta 1024 px). Conserva los borradores al alternar apartados y la selección al recargar. En **Cuenta** puedes cambiar tu nombre y correo; el correo exige confirmar la contraseña actual y se utiliza inmediatamente al iniciar sesión. En **Seguridad** puedes cambiar la contraseña: la sesión actual continúa y se revocan las otras sesiones y accesos recordados. [Cuenta, seguridad y comprobaciones](docs/34-AJUSTES-CUENTA-SEGURIDAD.md).

El portal **Administración** permite a las cuentas con rol administrador gestionar roles y activación, consultar el uso documental, elegir el tema predeterminado y revisar un registro de acciones. La primera cuenta se habilita con `docker compose exec backend php artisan fitos:make-admin correo@example.com`, usando el correo de una cuenta existente. Después, recarga la app para ver el acceso en el menú. [Administración, permisos y pruebas](docs/31-PORTAL-ADMINISTRACION.md).

En **Informes** puedes generar una vista previa semanal, mensual o personalizada (hasta 92 días) y descargar un PDF personal. Incluye cuerpo, entrenamiento completado, nutrición y actividad con muestras, cobertura y metodología. Respeta tus unidades y fechas. Si los datos cambian antes de descargar, hay que regenerar la vista previa. [Alcance y comprobaciones](docs/33-INFORMES-PERSONALES.md).

## Desarrollo sin Docker

Requisitos: PHP >=8.3 (ctype, fileinfo, mbstring, openssl, PDO PostgreSQL y SQLite, tokenizer, DOM/XML/XMLWriter, curl, zip y GD con PNG), Composer 2, Node 22 >=22.12 y PostgreSQL 16. Para la lectura PDF se requieren `poppler-utils`, `tesseract-ocr`, `tesseract-ocr-spa` y el idioma inglés de Tesseract. `composer.lock` y `package-lock.json` fijan dependencias.

Crea una base vacía `fitos` y un usuario PostgreSQL con permisos sobre ella; después:

```bash
cd backend
cp .env.example .env
composer install
# Configura DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME y DB_PASSWORD en .env.
php artisan key:generate
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

En otra terminal:

```bash
cd frontend
cp .env.example .env
npm ci
npm run dev
```

No hay seeds automáticos. Crea tu usuario desde la pantalla de registro. Para probar el build:

```bash
cd frontend
npm run build
npm run preview
```

## Pruebas

Para repetir toda la auditoría sin añadir registros a tu instalación, utiliza [el entorno desechable y los comandos del cierre de Fase 2](docs/27-CIERRE-FASE-2.md#comandos-reproducibles). `docker-compose.audit.yml` conserva datos solo durante la comprobación y no publica puertos.

Backend rápido, con SQLite en memoria (no toca la base de la aplicación):

```bash
cd backend
composer test
composer lint
```

La suite también se debe ejecutar con PostgreSQL. Crea una base **exclusiva para pruebas** llamada `fitos_test`; `RefreshDatabase` puede reconstruir sus tablas:

```bash
cd backend
DB_CONNECTION=pgsql DB_DATABASE=fitos_test php vendor/bin/phpunit
```

El resto de credenciales se toma de `backend/.env`; se puede sobrescribir `DB_HOST`, `DB_PORT`, `DB_USERNAME` y `DB_PASSWORD`. Reversibilidad de migraciones, únicamente en esa base de pruebas:

```bash
DB_DATABASE=fitos_test php artisan migrate
DB_DATABASE=fitos_test php artisan migrate:rollback --step=3
DB_DATABASE=fitos_test php artisan migrate
```

Dentro de Docker, ejecuta la suite rápida con un entorno de pruebas aislado en SQLite; no utiliza la base PostgreSQL de la aplicación:

```bash
docker compose exec -e APP_ENV=testing -e DB_CONNECTION=sqlite \
  -e DB_DATABASE=:memory: -e SESSION_DRIVER=array -e CACHE_STORE=array \
  backend composer test
docker compose exec backend composer lint
```

Frontend:

```bash
cd frontend
npm run lint
npm run typecheck
npm test
npm run build
npx playwright install --with-deps chromium
npm run test:e2e
```

E2E requiere ambos servidores levantados y una base de desarrollo/pruebas sin datos personales. Crea cuentas ficticias `e2e-…@example.test`, mediciones y archivos de prueba; no borra otras cuentas. Ejecuta contra un entorno desechable. Opcionalmente configura `E2E_BASE_URL` y `E2E_API_URL`. Las capturas y trazas se guardan en `frontend/test-results/`, ignorado por Git. El test verifica persistencia, CSRF y acceso denegado a una segunda cuenta, sin sustituir la API por mocks.

## Estructura y documentación

- `backend/app/`: Form Requests, Resources, Policies, Services, modelos y controladores.
- `backend/database/`: migraciones reversibles y factories de pruebas.
- `frontend/`: páginas, componentes, composables, cliente API tipado y pruebas Vitest/Playwright.
- `docker-compose.yml`, Dockerfiles y `scripts/setup.sh`: entorno local.
- [API y ejemplos curl](docs/API.md), [decisiones y limitaciones](docs/DECISIONES.md), [verificación](docs/VERIFICACION-FASE-1.md) y [Vertical 7](docs/20-VERIFICACION-VERTICAL-7-FASE-2.md).
- `docs/01…12`: especificaciones originales; `prompts/`: órdenes de trabajo originales.

Aún no incluye estimación de gasto o déficit, recomendaciones nutricionales, IA, OCR genérico de otros informes, integraciones externas, recuperación de contraseña por correo, exportador completo de cuenta ni despliegue productivo. La biblioteca de alimentos no consulta bases externas ni incluye datos precargados. La analítica de entrenamiento es descriptiva: no prescribe cargas ni modifica rutinas. La prescripción de una rutina sigue separada de las series históricas realizadas. Las estimaciones corporales no son diagnósticos. Los documentos nunca se sirven desde `public/`; no ejecutar `storage:link` para ellos.

## Despliegue inicial en Vercel

El proyecto Vercel conectado usa `vercel.json`: `backend` sirve `/api/*` y `/sanctum/*`; `frontend` sirve el resto. Para el frontend, define `NUXT_PUBLIC_API_BASE=/`. En el backend configura `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SANCTUM_STATEFUL_DOMAINS` (host sin esquema) y `FRONTEND_URL` (origen HTTPS), además de las variables de conexión PostgreSQL.

El preview funciona como comprobación del enrutamiento. Para usar cuentas y conservar datos se requiere una base PostgreSQL persistente y almacenamiento privado duradero para documentos. El contenedor actual ejecuta migraciones al arrancar; este despliegue no se considera listo para producción hasta preparar esos recursos y revisar ese proceso.
