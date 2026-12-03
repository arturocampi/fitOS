# Modelo de datos y cálculos

## Tablas Fase 1
- `users`: identidad y credenciales.
- `user_profiles`: `user_id` único, `height_cm` decimal opcional, `timezone`, `unit_system`.
- `body_measurements`: `id`, `user_id`, `measured_at` (instante UTC), `weight_kg`, `body_fat_percent`, `fat_mass_kg`, `skeletal_muscle_kg`, `lean_mass_kg`, `body_water_kg`, `basal_metabolic_rate_kcal`, `visceral_fat_level`, `waist_cm`, `chest_cm`, `arm_cm`, `thigh_cm`, `notes`, `source_type`, timestamps.
- `measurement_documents`: `id`, `user_id`, `body_measurement_id` nullable, `original_name`, `storage_path`, `mime_type`, `size_bytes`, `sha256`, `status`, timestamps.
- `goals`: `id`, `user_id`, `title`, `metric_key`, `start_value`, `target_value`, `start_date`, `target_date`, `status`, timestamps.

## Validaciones
Peso >0; altura >0; grasa corporal 0–100; perímetros >0; fechas razonables; metas con métricas permitidas. Campos opcionales de verdad, no rellenar con 0 cuando falta información. Índices por `(user_id, measured_at)` y relaciones. Borrado y cascadas deliberados.

## Cálculos
- IMC = peso_kg / (altura_m)^2, solo si ambos existen.
- Masa grasa estimada = peso_kg × porcentaje_grasa / 100, si no se proporciona masa grasa medida.
- Masa libre de grasa estimada = peso_kg − masa_grasa, si existen datos.
- Diferencia absoluta = valor_B − valor_A.
- Diferencia relativa (%) = (B − A) / A × 100, solo si A != 0.
- Diferencia entre porcentajes corporales = puntos porcentuales, además de cualquier cambio relativo si se muestra.
- Progreso hacia meta: manejar objetivos crecientes y decrecientes; evitar divisiones por cero, limitar barra a 0–100% sin ocultar sobrecumplimiento textual.

## Precisión y trazabilidad
Distinguir `observed`, `derived`, `estimated` en la respuesta API cuando corresponda. No sobrescribir medidas reportadas por una báscula con cálculos. Registrar fuente y fecha. Gráficos de tendencia no deben interpolar datos faltantes como si fueran mediciones reales.

## Datos históricos opcionales
Permitir importar registros reales mediante formulario/CSV futuro. No precargar datos personales del usuario sin que los confirme. Los seeders deben ser ficticios y etiquetados.

## Nutrición implementada en Fase 2

- `foods`: propietario, nombre, marca opcional y energía/proteína/carbohidratos/grasa/fibra por 100 g.
- `food_servings`: alimento, nombre y gramos positivos; se elimina en cascada con el alimento.
- Los nutrientes de una ración se calculan en lectura multiplicando cada valor conocido por `gramos / 100`. Un valor desconocido continúa siendo `null`.
- La energía estimada por macros usa `4P + 4C + 9G + 2F` únicamente cuando las cuatro entradas existen. Se conserva separada de la energía declarada.
