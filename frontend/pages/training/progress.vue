<script setup lang="ts">
import type { Envelope, Exercise, TrainingAnalytics, TrainingRecordSet, TrainingRecords } from '~/types/api'
import { equipmentOptions, muscleGroups } from '~/services/exercises'
import { formatNumber, localDateTime } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'

const api = useApi()
const { timezone, unitSystem } = useAuth()
const { date } = useDates()
const { busy, error, run } = useTask()
const analytics = ref<TrainingAnalytics>()
const records = ref<TrainingRecords>()
const exercises = ref<Exercise[]>([])
const from = ref('')
const to = ref('')
const exerciseId = ref('')

function today() {
  return localDateTime(new Date().toISOString(), timezone.value).slice(0, 10)
}

function rangeStart(days: number) {
  const value = new Date(`${today()}T12:00:00Z`)
  value.setUTCDate(value.getUTCDate() - days + 1)
  return value.toISOString().slice(0, 10)
}

function query() {
  const params = new URLSearchParams({
    ...(from.value ? { from: from.value } : {}),
    ...(to.value ? { to: to.value } : {}),
    ...(exerciseId.value ? { exercise_id: exerciseId.value } : {}),
  })
  return params.size ? `?${params}` : ''
}

async function fetchProgress() {
  const suffix = query()
  const [analyticsResponse, recordsResponse] = await Promise.all([
    api.request<Envelope<TrainingAnalytics>>(`/training/analytics${suffix}`),
    api.request<Envelope<TrainingRecords>>(`/training/records${suffix}`),
  ])
  analytics.value = analyticsResponse.data
  records.value = recordsResponse.data
}

async function load() {
  exercises.value = await api.all<Exercise>('/training/exercises?status=all')
  await fetchProgress()
}

function apply() {
  run(fetchProgress)
}

function setRange(days: number) {
  if (!days) {
    from.value = ''
    to.value = ''
  } else {
    from.value = rangeStart(days)
    to.value = today()
  }
  apply()
}

function weight(value: number | null | undefined) {
  return formatNumber(toDisplay(value, 'kg', unitSystem.value))
}

function setDescription(set: TrainingRecordSet | null) {
  if (!set) return 'Sin carga conocida'
  return `${weight(set.load_kg)} ${displayUnit('kg', unitSystem.value)} × ${set.repetitions}`
}

onMounted(() => {
  from.value = rangeStart(90)
  to.value = today()
  run(load)
})
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">ENTRENAMIENTO · ANÁLISIS</p>
        <h1>Progreso</h1>
        <p class="muted">Volumen externo y mejores registros de tus sesiones completadas.</p>
      </div>
      <UButton to="/training/sessions" color="gray">Ir a entrenar</UButton>
    </div>
    <ErrorNotice :error="error" />

    <section class="panel training-progress-filters">
      <div class="range-tabs" aria-label="Período de entrenamiento">
        <button :disabled="busy" @click="setRange(30)">30 días</button>
        <button :disabled="busy" @click="setRange(90)">90 días</button>
        <button :disabled="busy" @click="setRange(365)">12 meses</button>
        <button :disabled="busy" @click="setRange(0)">Todo</button>
      </div>
      <form class="progress-filter-form" @submit.prevent="apply">
        <DateInput v-model="from" label="Desde" />
        <DateInput v-model="to" label="Hasta" />
        <label>Ejercicio<select v-model="exerciseId"><option value="">Todos</option><option v-for="exercise in exercises" :key="exercise.id" :value="String(exercise.id)">{{ exercise.name }}</option></select></label>
        <UButton type="submit" :loading="busy">Aplicar</UButton>
      </form>
    </section>

    <LoadingState v-if="busy && !analytics" />
    <template v-else-if="analytics">
      <div class="metrics-grid training-summary">
        <article class="metric-card"><p>SESIONES COMPLETADAS</p><strong class="metric-value">{{ analytics.summary.completed_sessions }}</strong><small>en el período</small></article>
        <article class="metric-card"><p>VOLUMEN CONOCIDO</p><strong class="metric-value">{{ weight(analytics.summary.total_volume_kg) }}</strong><small>{{ analytics.summary.total_volume_kg == null ? 'sin cargas conocidas' : displayUnit('kg', unitSystem) }}</small></article>
        <article class="metric-card"><p>SERIES DE TRABAJO</p><strong class="metric-value">{{ analytics.summary.completed_working_sets }}</strong><small>{{ analytics.summary.known_volume_sets }} con volumen calculable</small></article>
        <article class="metric-card"><p>DATOS INCOMPLETOS</p><strong class="metric-value">{{ analytics.summary.unknown_volume_sets }}</strong><small>series sin carga o repeticiones</small></article>
      </div>

      <section v-if="analytics.series.length" class="panel chart-panel">
        <div class="section-heading">
          <div><h2>Volumen por entrenamiento</h2><p class="muted">Solo series de tipo trabajo, realizadas y con carga/repeticiones conocidas.</p></div>
        </div>
        <TrainingVolumeChart :points="analytics.series" :timezone="timezone" :unit-system="unitSystem" />
        <p class="small muted">Los huecos del gráfico son sesiones sin volumen calculable; no se conectan ni se sustituyen por cero.</p>
      </section>
      <EmptyState v-else title="Sin sesiones completadas" description="Completa un entrenamiento dentro del período para empezar a analizarlo." />

      <section class="records-section">
        <div class="section-heading">
          <div><p class="eyebrow">MEJORES REGISTROS</p><h2>Por ejercicio</h2></div>
        </div>
        <div v-if="records?.records.length" class="training-records-grid">
          <article v-for="record in records.records" :key="record.key" class="panel training-record-card">
            <div><h3>{{ record.exercise_name }}</h3><p class="small muted">{{ muscleGroups[record.primary_muscle_group] || record.primary_muscle_group }} · {{ equipmentOptions[record.equipment] || record.equipment }}</p></div>
            <dl>
              <div><dt>Mayor carga registrada</dt><dd>{{ setDescription(record.max_load) }}</dd><small v-if="record.max_load" class="muted">{{ date(record.max_load.performed_at) }}</small></div>
              <div><dt>Mejor serie por volumen</dt><dd>{{ setDescription(record.best_set) }}</dd><small v-if="record.best_set" class="muted">{{ weight(record.best_set.volume_kg) }} {{ displayUnit('kg', unitSystem) }} totales</small></div>
              <div class="estimated-record"><dt>1RM estimado</dt><dd>{{ record.estimated_1rm ? `${weight(record.estimated_1rm.value_kg)} ${displayUnit('kg', unitSystem)}` : '—' }}</dd><small class="muted">Estimación Epley, no levantamiento real</small></div>
            </dl>
          </article>
        </div>
        <EmptyState v-else-if="records" title="Sin récords calculables" description="Se necesitan series de trabajo completadas; la carga es necesaria para carga máxima y estimaciones." />
      </section>

      <section v-if="records" class="panel methodology-note">
        <h2>Metodología</h2>
        <p>Volumen externo = carga × repeticiones. No se añade el peso corporal a ejercicios sin carga externa.</p>
        <p>El 1RM usa {{ records.formula.label }}: {{ records.formula.expression }}, solo entre {{ records.formula.minimum_repetitions }} y {{ records.formula.maximum_repetitions }} repeticiones y con carga positiva. Es una estimación descriptiva, no una recomendación.</p>
      </section>
    </template>
  </div>
</template>
