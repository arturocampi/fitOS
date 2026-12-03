<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>{{ $present->title() }}</title>
<style>
@page { margin: 38px 42px 48px; }
body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #152536; line-height: 1.5; }
h1 { font-size: 25px; margin: 5px 0 8px; color: #035c7d; }
h2 { font-size: 15px; margin: 22px 0 8px; border-bottom: 1px solid #d6e0e9; padding-bottom: 6px; page-break-after: avoid; }
p { margin: 6px 0; } .muted { color: #526477; } .brand { font-size: 16px; font-weight: bold; color: #036b91; }
.notice { background: #e4f4fb; border: 1px solid #99cbdf; padding: 10px; margin: 12px 0; }
table { width: 100%; border-collapse: collapse; margin: 10px 0; font-size: 8px; }
thead { display: table-header-group; } tr { page-break-inside: avoid; }
th, td { padding: 6px 5px; border-bottom: 1px solid #d6e0e9; text-align: left; vertical-align: top; }
th { color: #035c7d; background: #f3f6fa; } small { font-size: 7px; color: #526477; }
.metric { font-size: 11px; } .page-break { page-break-before: always; } li { margin-bottom: 6px; }
</style></head><body>
<div class="brand">FitOS · Informe personal</div>
<h1>{{ $present->title() }}</h1>
<p>{{ $report['owner_name'] }} · {{ $present->date($report['period']['from']) }} — {{ $present->date($report['period']['to']) }}</p>
<p class="muted">Generado: {{ $present->date($report['generated_at'], true) }} · Zona: {{ $report['period']['timezone'] }}</p>
<div class="notice">Días con algún registro: <strong>{{ $report['coverage']['recorded_days'] }} / {{ $report['period']['days'] }}</strong>.
@if($report['period']['in_progress']) Período en curso: datos hasta hoy; el período natural termina el {{ $present->date($report['period']['calendar_end']) }}. @endif
Los datos ausentes se muestran como «—» y no equivalen a cero.</div>

<h2>Composición corporal</h2>
<p>{{ $present->counted($report['body']['records'], 'medición', 'mediciones') }} en {{ $present->counted($report['body']['recorded_days'], 'día', 'días') }}.
@foreach($report['body']['sources'] as $source => $count) {{ \App\Services\ReportPresentation::SOURCES[$source] ?? $source }}: {{ $count }}. @endforeach</p>
<table><thead><tr><th>Métrica</th><th>Primera muestra</th><th>Última muestra</th><th>Variación</th><th>Muestras</th></tr></thead><tbody>
@foreach($report['body']['metrics'] as $metric)
<tr><td>{{ \App\Services\ReportPresentation::METRICS[$metric['key']] }}</td>
@foreach(['first', 'last'] as $position)<td>{{ $present->number($metric[$position]['value'] ?? null, $metric['unit']) }}
@if($metric[$position])<br><small>{{ $present->date($metric[$position]['date']) }} · {{ \App\Services\ReportPresentation::KINDS[$metric[$position]['kind']] }} · {{ \App\Services\ReportPresentation::SOURCES[$metric[$position]['source_type']] ?? $metric[$position]['source_type'] }}</small>@endif</td>@endforeach
<td>{{ $metric['difference'] !== null && $metric['difference'] > 0 ? '+' : '' }}{{ $present->number($metric['difference'], $metric['difference_unit']) }}</td><td>{{ $metric['samples'] }}</td></tr>
@endforeach</tbody></table>

<h2>Entrenamiento completado</h2>
<p class="metric">{{ $present->counted($report['training']['completed_sessions'], 'sesión', 'sesiones') }} · {{ $present->counted($report['training']['completed_working_sets'], 'serie de trabajo realizada', 'series de trabajo realizadas') }}.</p>
<p>Volumen conocido: <strong>{{ $present->number($report['training']['total_volume_kg'], 'kg') }}</strong> · {{ $present->counted($report['training']['known_volume_sets'], 'serie', 'series') }} con datos de carga y repeticiones; {{ $present->counted($report['training']['unknown_volume_sets'], 'serie', 'series') }} con volumen desconocido.</p>
<p class="muted">Solo carga externa por repeticiones. Se excluyen sesiones en curso/canceladas, series sin realizar y otros tipos de serie.</p>

<h2>Nutrición registrada</h2>
<p>{{ $report['nutrition']['recorded_days'] }} / {{ $report['period']['days'] }} días con registros · {{ $report['nutrition']['intakes'] }} ingestas y {{ $report['nutrition']['imported_meals'] }} resúmenes importados.</p>
<table><thead><tr><th>Nutriente</th><th>Total de días registrados</th><th>Media por día con dato completo</th><th>Días completos / registrados</th></tr></thead><tbody>
@foreach(\App\Services\ReportPresentation::NUTRIENTS as $field => [$label, $unit])<tr><td>{{ $label }}</td><td>{{ $present->number($report['nutrition']['nutrients'][$field]['total'], $unit) }}</td><td>{{ $present->number($report['nutrition']['nutrients'][$field]['average'], $unit) }}</td><td>{{ $report['nutrition']['nutrients'][$field]['known_days'] }} / {{ $report['nutrition']['recorded_days'] }}</td></tr>@endforeach
</tbody></table><p class="muted">El total requiere ese nutriente completo en todos los días registrados. La media usa solo los días completos de cada nutriente; los días sin ingestas no se incluyen como cero.</p>

<h2>Actividad registrada</h2>
<table><thead><tr><th>Actividad</th><th>Total registrado</th><th>Muestra</th><th>Media</th></tr></thead><tbody>
<tr><td>Pasos</td><td>{{ $present->number($report['activity']['steps']['total_steps']) }}</td><td>{{ $present->counted($report['activity']['steps']['recorded_days'], 'día', 'días') }}</td><td>{{ $present->number($report['activity']['steps']['average_steps']) }} por día registrado</td></tr>
<tr><td>Cardio</td><td>{{ $present->number($report['activity']['cardio']['total_duration_seconds'] === null ? null : $report['activity']['cardio']['total_duration_seconds'] / 60, 'min') }}<br>{{ $present->number($report['activity']['cardio']['total_distance_km'], 'km') }}</td><td>{{ $present->counted($report['activity']['cardio']['sessions'], 'sesión', 'sesiones') }} · {{ $report['activity']['cardio']['known_distance_sessions'] }} con distancia</td><td>—</td></tr>
<tr><td>Sueño</td><td>{{ $present->number($report['activity']['sleep']['total_duration_seconds'] === null ? null : $report['activity']['sleep']['total_duration_seconds'] / 3600, 'h') }}</td><td>{{ $present->counted($report['activity']['sleep']['logs'], 'registro', 'registros') }} en {{ $present->counted($report['activity']['sleep']['recorded_days'], 'día', 'días') }}</td><td>{{ $present->number($report['activity']['sleep']['average_hours_per_recorded_day'], 'h') }} por día registrado</td></tr>
</tbody></table>

@php($activeDays = array_values(array_filter($report['days'], fn ($day) => $day['has_data'])))
@if(count($activeDays))
<h2 class="page-break">Detalle diario · Nutrición</h2><p class="muted">Solo días con algún registro. Un guion significa que el dato no está disponible o está incompleto.</p>
<table><thead><tr><th>Fecha</th><th>kcal</th><th>Proteínas (g)</th><th>Carbohidratos (g)</th><th>Grasas (g)</th><th>Fibra (g)</th></tr></thead><tbody>
@foreach($activeDays as $day)<tr><td>{{ $present->date($day['date']) }}</td>@foreach(\App\Services\ReportPresentation::NUTRIENTS as $field => $meta)<td>{{ $present->number($day['nutrition'][$field], $meta[1], false) }}</td>@endforeach</tr>@endforeach
</tbody></table>
<h2>Detalle diario · Cuerpo y actividad</h2>
<table><thead><tr><th>Fecha</th><th>Peso ({{ $present->unit('kg') }})</th><th>Sesiones completadas</th><th>Pasos</th><th>Cardio (min)</th><th>Sueño (h)</th></tr></thead><tbody>
@foreach($activeDays as $day)<tr><td>{{ $present->date($day['date']) }}</td><td>{{ $present->number($day['weight_kg'], 'kg', false) }}</td><td>{{ $day['completed_sessions'] }}</td><td>{{ $present->number($day['steps']) }}</td><td>{{ $present->number($day['cardio_minutes']) }}</td><td>{{ $present->number($day['sleep_hours']) }}</td></tr>@endforeach
</tbody></table>
@endif
<h2>Metodología y límites</h2><ul>@foreach($report['methodology'] as $note)<li>{{ $note }}</li>@endforeach</ul>
</body></html>
