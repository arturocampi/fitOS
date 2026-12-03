# Criterios de aceptación de Fase 1

Una tarea está terminada solo si funciona extremo a extremo, con datos persistidos y permisos verificados.

## Checklist

Estado auditado formalmente el 2026-11-09 con `prompts/02-REVISAR-FASE-1.md`. Evidencias y límites en [VERIFICACION-FASE-1.md](VERIFICACION-FASE-1.md). Los 18 criterios están verificados.

- [x] `docker compose up --build` inicia servicios documentados y saludables.
- [x] Las migraciones crean todas las tablas y claves necesarias.
- [x] Usuario puede registrarse, iniciar y cerrar sesión.
- [x] Un usuario no puede leer ni modificar datos de otro.
- [x] Se puede crear, editar, listar y eliminar una medición.
- [x] Se validan campos, unidades, fechas y datos opcionales.
- [x] Dashboard muestra última medición y variaciones correctas.
- [x] Gráfico refleja registros reales y filtros temporales.
- [x] Comparador maneja fechas, nulos y puntos porcentuales.
- [x] Se pueden crear, editar y consultar objetivos cuantitativos.
- [x] Se puede subir PDF/JPG/PNG a almacenamiento privado.
- [x] Se puede descargar un documento solo siendo su propietario.
- [x] Se puede asociar un documento a una medición y revisar datos manualmente.
- [x] Existen estados de carga, vacío y error.
- [x] Interfaz utilizable en móvil y escritorio.
- [x] Tests backend y frontend relevantes pasan.
- [x] README explica instalación, comandos y limitaciones reales.
- [x] No hay API keys, datos privados ni archivos subidos en Git.

## Demostración mínima
Desde una instalación limpia: crear cuenta → registrar dos mediciones → ver gráfico → comparar → crear objetivo → subir informe → introducir datos manualmente → descargar documento → cerrar sesión. Repetir pruebas de autorización con segunda cuenta.
