# API REST v1

Prefijo `/api/v1`. JSON consistente. Auth vía Sanctum. Todas las rutas de datos requieren sesión y verificación de propietario.

## Endpoints Fase 1
- `GET /me`, `PATCH /me/profile`
- `GET /dashboard?from=&to=`
- `GET /measurements?from=&to=&page=&per_page=`
- `POST /measurements`
- `GET /measurements/{id}`
- `PATCH /measurements/{id}`
- `DELETE /measurements/{id}`
- `GET /measurements/compare?first_id=&second_id=` (definir rutas específicas antes de rutas con `{id}`)
- `GET /goals`, `POST /goals`, `GET /goals/{id}`, `PATCH /goals/{id}`, `DELETE /goals/{id}`
- `GET /documents`, `POST /documents` (multipart), `GET /documents/{id}`, `GET /documents/{id}/download`, `PATCH /documents/{id}`, `DELETE /documents/{id}`.

## Convenciones
- Fechas/timestamps ISO 8601; fechas de calendario `YYYY-MM-DD`.
- Errores: `{ "message": "...", "errors": { "field": ["..."] } }` para 422; 401, 403, 404 según corresponda.
- Listas paginadas con `data`, `links`, `meta` estilo Laravel Resources.
- No devolver rutas internas de almacenamiento ni nombres de archivos físicos.
- `dashboard` entrega últimas métricas, diferencias y series cronológicas con unidades y fechas.
- No mezclar métricas de usuarios ni incluir campos secretos en recursos.

## Contratos de ejemplo
`POST /measurements`:
```json
{"measured_at":"2026-11-08T08:00:00+01:00","weight_kg":77.2,"body_fat_percent":15.0,"source_type":"manual"}
```
Respuesta `201` con `data.id`, campos normalizados y metadatos.

`POST /documents`: `file` multipart y `body_measurement_id` opcional; devolver estado `uploaded` o `review_required`, nunca `completed` por extracción inexistente.

## Documentación
Generar OpenAPI o documentación equivalente verificable y ejemplos curl. Evitar cambios de contrato silenciosos.
