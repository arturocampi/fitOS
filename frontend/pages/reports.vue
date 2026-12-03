<script setup lang="ts">
import type { Envelope, PersonalReport } from '~/types/api'
import { fields, formatNumber, kinds, sources } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
import { formatCalendarDate, formatInstant } from '~/services/dates'
import { nutritionFields, formatNutrient } from '~/services/foods'
const nutrientKeys = Object.keys(nutritionFields) as (keyof PersonalReport['days'][number]['nutrition'])[]
const api = useApi()
const { timezone } = useAuth()
const { busy, error, run } = useTask()
const today = new Intl.DateTimeFormat('sv-SE', { timeZone: timezone.value }).format(new Date())
const weekStart = new Date(`${today}T12:00:00Z`)
weekStart.setUTCDate(weekStart.getUTCDate() - 6)
const form = reactive({ period: 'week', reference_date: today, from: weekStart.toISOString().slice(0, 10), to: today })
const report = ref<PersonalReport>()
const applied = ref<Record<string, string>>()
const notice = ref('')
const parameters = (): Record<string, string> => form.period === 'custom' ? { period: form.period, from: form.from, to: form.to } : { period: form.period, reference_date: form.reference_date }
const dirty = computed(() => report.value && JSON.stringify(parameters()) !== JSON.stringify(applied.value))
const activeDays = computed(() => report.value?.days.filter(day => day.has_data) ?? [])
const title = computed(() => report.value?.period.kind === 'week' ? 'Informe semanal' : report.value?.period.kind === 'month' ? 'Informe mensual' : 'Informe personalizado')
const date = (value: string) => formatCalendarDate(value, report.value!.preferences.date_format)
const number = (value: number | null | undefined, unit = '') => value == null ? '—' : `${formatNumber(toDisplay(value, unit, report.value!.preferences.unit_system))}${unit ? ` ${displayUnit(unit, report.value!.preferences.unit_system)}` : ''}`
const metricLabel = (key: string) => fields.find(field => field.key === key)?.label ?? (key === 'bmi' ? 'IMC' : key)
const counted = (count: number, singular: string, plural: string) => `${count} ${count === 1 ? singular : plural}`
async function generate() {
  if (busy.value) return
  const query = parameters()
  notice.value = ''
  await run(async () => {
    report.value = undefined
    const response = await api.request<Envelope<PersonalReport>>(`/reports/summary?${new URLSearchParams(query)}`)
    applied.value = query
    report.value = response.data
  })
}
async function download() {
  if (busy.value || !report.value || !applied.value || dirty.value) return
  const current = report.value
  notice.value = ''
  await run(async () => {
    await api.download(`/reports/pdf?${new URLSearchParams({ ...applied.value, expected_digest: current.digest })}`, `fitos-informe-${current.period.from}_${current.period.to}.pdf`)
    notice.value = 'PDF preparado para la descarga.'
  })
}
onMounted(generate)
</script>

<template>
  <div class="reports-page">
    <div class="page-heading"><div><p class="eyebrow">TUS REGISTROS, CON CONTEXTO</p><h1>Informes</h1><p class="muted">Revisa tus períodos y descarga un resumen personal en PDF.</p></div></div>
    <form class="panel report-controls" aria-label="Período del informe" @submit.prevent="generate">
      <label>Tipo de informe<select v-model="form.period" aria-label="Tipo de informe" :disabled="busy"><option value="week">Semanal</option><option value="month">Mensual</option><option value="custom">Personalizado</option></select></label>
      <DateInput v-if="form.period !== 'custom'" v-model="form.reference_date" label="Fecha de referencia" required min="1900-01-01" :max="today" />
      <template v-else><DateInput v-model="form.from" label="Desde" required min="1900-01-01" :max="form.to || today" /><DateInput v-model="form.to" label="Hasta" required :min="form.from" :max="today" /></template>
      <UButton type="submit" :loading="busy" :disabled="busy">Generar vista previa</UButton>
      <p class="small muted report-filter-help">Semana de lunes a domingo o mes natural. Los períodos en curso terminan hoy. El intervalo personalizado admite hasta 92 días.</p>
    </form>
    <ErrorNotice :error="error" />
    <p v-if="notice" class="success-notice" role="status">{{ notice }}</p>
    <LoadingState v-if="busy && !report" />
    <article v-if="report" class="report-preview" aria-label="Vista previa del informe">
      <div class="panel report-overview">
        <div class="section-heading"><div><h2>{{ title }}</h2><p class="muted">{{ date(report.period.from) }} — {{ date(report.period.to) }} · {{ report.period.timezone }}</p></div><UButton :disabled="busy || dirty" @click="download">Descargar PDF</UButton></div>
        <p>{{ report.coverage.recorded_days }} de {{ report.period.days }} días con algún registro.</p>
        <p v-if="report.period.in_progress" class="small muted">Período en curso: datos hasta hoy. El período natural termina el {{ date(report.period.calendar_end) }}.</p>
        <p v-if="!report.coverage.recorded_days" class="small muted">No hay registros en este período. Puedes elegir otro intervalo; los datos ausentes no se consideran ceros.</p>
        <p v-if="dirty" class="small report-dirty">Has cambiado el período. Genera la vista previa antes de descargar.</p>
        <small class="muted">Generado: {{ formatInstant(report.generated_at, report.period.timezone, report.preferences.date_format, true) }}. Las medias describen únicamente lo que has registrado.</small>
      </div>

      <section class="panel" aria-label="Composición corporal del informe">
        <h2>Composición corporal</h2><p class="small muted">{{ counted(report.body.records, 'medición', 'mediciones') }} en {{ counted(report.body.recorded_days, 'día', 'días') }}. <span v-for="(count, source) in report.body.sources" :key="source">{{ sources[source] ?? source }}: {{ count }}. </span></p>
        <p v-if="!report.body.records" class="muted">Sin mediciones corporales en este período.</p>
        <div v-else class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Métricas corporales del informe"><table><thead><tr><th>Métrica</th><th>Primera muestra</th><th>Última muestra</th><th>Variación</th><th>Muestras</th></tr></thead><tbody><tr v-for="metric in report.body.metrics" :key="metric.key"><td>{{ metricLabel(metric.key) }}</td><td v-for="position in (['first', 'last'] as const)" :key="position">{{ number(metric[position]?.value, metric.unit) }}<small v-if="metric[position]" class="report-sample">{{ date(metric[position]!.date) }} · {{ kinds[metric[position]!.kind] }} · {{ sources[metric[position]!.source_type] ?? metric[position]!.source_type }}</small></td><td>{{ metric.difference != null && metric.difference > 0 ? '+' : '' }}{{ number(metric.difference, metric.difference_unit) }}</td><td>{{ metric.samples }}<small class="report-sample">{{ counted(metric.recorded_days, 'día', 'días') }}</small></td></tr></tbody></table></div>
      </section>

      <section class="panel" aria-label="Entrenamiento del informe"><h2>Entrenamiento completado</h2><div class="report-stat-grid"><div><span>Sesiones completadas</span><strong>{{ report.training.completed_sessions }}</strong></div><div><span>Series de trabajo realizadas</span><strong>{{ report.training.completed_working_sets }}</strong></div><div><span>Volumen conocido</span><strong>{{ number(report.training.total_volume_kg, 'kg') }}</strong></div></div><p class="small muted">{{ counted(report.training.known_volume_sets, 'serie', 'series') }} con datos de carga y repeticiones · {{ report.training.unknown_volume_sets }} con volumen desconocido. Solo carga externa por repeticiones; se excluyen sesiones en curso/canceladas y series sin realizar o de otros tipos.</p></section>

      <section class="panel" aria-label="Nutrición del informe"><h2>Nutrición registrada</h2><p class="small muted">{{ report.nutrition.recorded_days }} de {{ report.period.days }} días con registros · {{ report.nutrition.intakes }} ingestas y {{ report.nutrition.imported_meals }} resúmenes importados.</p><div class="table-scroll" tabindex="0" role="region" aria-label="Totales nutricionales del informe"><table><thead><tr><th>Nutriente</th><th>Total de días registrados</th><th>Media por día con dato completo</th><th>Días completos / registrados</th></tr></thead><tbody><tr v-for="key in nutrientKeys" :key="key"><td>{{ nutritionFields[key].label }}</td><td>{{ formatNutrient(report.nutrition.nutrients[key].total, key) }} {{ nutritionFields[key].unit }}</td><td>{{ formatNutrient(report.nutrition.nutrients[key].average, key) }} {{ nutritionFields[key].unit }}</td><td>{{ report.nutrition.nutrients[key].known_days }} / {{ report.nutrition.recorded_days }}</td></tr></tbody></table></div><p class="small muted">El total requiere ese nutriente completo en todos los días registrados. La media usa solo los días completos de cada nutriente. Los días sin ingestas no se añaden como cero.</p></section>

      <section class="panel" aria-label="Actividad del informe"><h2>Actividad registrada</h2><div class="report-stat-grid"><div><span>Pasos registrados</span><strong>{{ number(report.activity.steps.total_steps) }}</strong><small>{{ counted(report.activity.steps.recorded_days, 'día', 'días') }} · Media {{ number(report.activity.steps.average_steps) }} por día registrado</small></div><div><span>Cardio registrado</span><strong>{{ number(report.activity.cardio.total_duration_seconds == null ? null : report.activity.cardio.total_duration_seconds / 60, 'min') }}</strong><small>{{ counted(report.activity.cardio.sessions, 'sesión', 'sesiones') }} · {{ number(report.activity.cardio.total_distance_km, 'km') }} · {{ report.activity.cardio.known_distance_sessions }} con distancia</small></div><div><span>Sueño registrado</span><strong>{{ number(report.activity.sleep.total_duration_seconds == null ? null : report.activity.sleep.total_duration_seconds / 3600, 'h') }}</strong><small>{{ counted(report.activity.sleep.logs, 'registro', 'registros') }} en {{ counted(report.activity.sleep.recorded_days, 'día', 'días') }} · Media {{ number(report.activity.sleep.average_hours_per_recorded_day, 'h') }} por día registrado</small></div></div></section>

      <section v-if="activeDays.length" class="panel" aria-label="Detalle diario del informe"><h2>Detalle diario</h2><p class="small muted">Solo días con algún registro. Un guion identifica datos ausentes o incompletos.</p><div class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Nutrición diaria del informe"><table><thead><tr><th>Fecha</th><th v-for="key in nutrientKeys" :key="key">{{ nutritionFields[key].label }} ({{ nutritionFields[key].unit }})</th></tr></thead><tbody><tr v-for="day in activeDays" :key="day.date"><td>{{ date(day.date) }}</td><td v-for="key in nutrientKeys" :key="key">{{ formatNutrient(day.nutrition[key], key) }}</td></tr></tbody></table></div><div class="table-scroll bounded-table-scroll report-daily-activity" tabindex="0" role="region" aria-label="Cuerpo y actividad diarios del informe"><table><thead><tr><th>Fecha</th><th>Peso</th><th>Sesiones completadas</th><th>Pasos</th><th>Cardio (min)</th><th>Sueño (h)</th></tr></thead><tbody><tr v-for="day in activeDays" :key="day.date"><td>{{ date(day.date) }}</td><td>{{ number(day.weight_kg, 'kg') }}</td><td>{{ day.completed_sessions }}</td><td>{{ number(day.steps) }}</td><td>{{ number(day.cardio_minutes) }}</td><td>{{ number(day.sleep_hours) }}</td></tr></tbody></table></div></section>
      <details class="panel report-methodology"><summary>Metodología y límites del informe</summary><ul><li v-for="note in report.methodology" :key="note">{{ note }}</li></ul></details>
    </article>
  </div>
</template>
