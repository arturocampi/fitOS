<script setup lang="ts">
import type { ActivityRecord, ActivitySummary, Envelope, Page } from '~/types/api'
import { activityTabs, cardioTypes, sleepQualities, type ActivityKind, type activityPayload } from '~/services/activity'
import { formatNumber, rangeQuery } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
const api = useApi()
const { timezone, unitSystem } = useAuth()
const { calendarDate, dateTime } = useDates()
const { busy, error, run } = useTask()
const initialRange = new URLSearchParams(rangeQuery(30, timezone.value).slice(1))
const filters = reactive({ from: initialRange.get('from') ?? '', to: initialRange.get('to') ?? '' })
const applied = ref({ ...filters })
const kind = ref<ActivityKind>('steps')
const currentTab = computed(() => activityTabs.find(tab => tab.kind === kind.value)!)
const list = ref<Page<ActivityRecord>>()
const summary = ref<ActivitySummary>()
const page = ref(1)
const showForm = ref(false)
const editing = ref<ActivityRecord | null>(null)
const requestId = ref('')
const notice = ref('')
const formPanel = ref<HTMLElement>()
const hasRecords = computed(() => summary.value && (kind.value === 'steps' ? summary.value.steps.recorded_days : kind.value === 'cardio' ? summary.value.cardio.sessions : summary.value.sleep.logs) > 0)
async function fetchHistory() {
  list.value = await api.request<Page<ActivityRecord>>(`/activity/${kind.value}?${new URLSearchParams({ ...applied.value, page: String(page.value) })}`)
}
async function fetchAll() {
  summary.value = undefined
  list.value = undefined
  const [, response] = await Promise.all([fetchHistory(), api.request<Envelope<ActivitySummary>>(`/activity/summary?${new URLSearchParams(applied.value)}`)])
  summary.value = response.data
}
function apply() {
  applied.value = { ...filters }
  page.value = 1
  run(fetchAll)
}
function preset(days: number) {
  const params = new URLSearchParams(rangeQuery(days, timezone.value).slice(1))
  filters.from = params.get('from') ?? ''
  filters.to = params.get('to') ?? ''
  apply()
}
function selectTab(value: ActivityKind) {
  if (busy.value || value === kind.value) return
  kind.value = value
  showForm.value = false
  editing.value = null
  notice.value = ''
  page.value = 1
  list.value = undefined
  run(fetchHistory)
}
function tabKey(event: KeyboardEvent) {
  const index = activityTabs.findIndex(tab => tab.kind === kind.value)
  const next = event.key === 'ArrowRight' ? (index + 1) % 3 : event.key === 'ArrowLeft' ? (index + 2) % 3 : event.key === 'Home' ? 0 : event.key === 'End' ? 2 : null
  if (next === null || busy.value) return
  event.preventDefault()
  const nextKind = activityTabs[next]!.kind
  selectTab(nextKind)
  document.getElementById(`activity-tab-${nextKind}`)?.focus()
}
async function openForm(record: ActivityRecord | null = null) {
  editing.value = record
  requestId.value = crypto.randomUUID()
  showForm.value = true
  notice.value = ''
  await nextTick()
  formPanel.value?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })
  formPanel.value?.querySelector<HTMLInputElement>('input:not([aria-hidden="true"]), select')?.focus({ preventScroll: true })
}
async function save(payload: ReturnType<typeof activityPayload>) {
  if (editing.value && !confirm('¿Confirmas los cambios en este registro de actividad?')) return
  await run(async () => {
    await api.request(editing.value ? `/activity/${kind.value}/${editing.value.id}` : `/activity/${kind.value}`, editing.value ? 'PATCH' : 'POST', {
      ...payload, ...(!editing.value && kind.value !== 'steps' ? { client_request_id: requestId.value } : {}),
    })
    showForm.value = false
    editing.value = null
    notice.value = 'Registro guardado.'
    await fetchAll()
  })
}
async function remove(record: ActivityRecord) {
  if (!confirm('¿Eliminar este registro de actividad?')) return
  await run(async () => {
    await api.request(`/activity/${kind.value}/${record.id}`, 'DELETE')
    showForm.value = false
    editing.value = null
    notice.value = 'Registro eliminado.'
    page.value = 1
    await fetchAll()
  })
}
function changePage(value: number) { if (!busy.value) { page.value = value; run(fetchHistory) } }
onMounted(() => run(fetchAll))
</script>
<template>
  <div>
    <div class="page-heading"><div><p class="eyebrow">TU ACTIVIDAD COTIDIANA</p><h1>Actividad</h1><p class="muted">Pasos, cardio y sueño registrados por ti.</p></div><UButton :disabled="busy" @click="openForm()">+ Registrar {{ currentTab.label.toLowerCase() }}</UButton></div>
    <ErrorNotice :error="error" />
    <p v-if="notice" class="success-notice" role="status">{{ notice }}</p>
    <section class="panel activity-period" aria-label="Período de actividad">
      <div class="range-tabs" aria-label="Intervalos rápidos"><button :disabled="busy" @click="preset(7)">7 días</button><button :disabled="busy" @click="preset(30)">30 días</button><button :disabled="busy" @click="preset(90)">90 días</button><button :disabled="busy" @click="preset(365)">12 meses</button></div>
      <form class="activity-filters" @submit.prevent="apply"><DateInput v-model="filters.from" label="Desde" required :max="filters.to" :disabled="busy" /><DateInput v-model="filters.to" label="Hasta" required :min="filters.from" :disabled="busy" /><UButton type="submit" color="gray" :loading="busy">Aplicar período</UButton></form>
      <p class="small muted">Hasta 366 días. Las fechas y horas usan tu zona: {{ timezone }}.</p>
    </section>
    <div class="activity-tabs" role="tablist" aria-label="Tipo de actividad" @keydown="tabKey"><button v-for="tab in activityTabs" :id="`activity-tab-${tab.kind}`" :key="tab.kind" type="button" role="tab" :aria-selected="kind === tab.kind" :aria-controls="`activity-panel-${tab.kind}`" :tabindex="kind === tab.kind ? 0 : -1" :aria-disabled="busy" @click="selectTab(tab.kind)">{{ tab.label }}</button></div>
    <section :id="`activity-panel-${kind}`" role="tabpanel" :aria-labelledby="`activity-tab-${kind}`" :aria-busy="busy">
      <div v-if="showForm" ref="formPanel" class="activity-form-anchor"><ActivityForm :key="`${kind}-${editing?.id ?? requestId}`" :kind="kind" :record="editing" :busy="busy" @save="save" @cancel="showForm = false; editing = null" /></div>
      <LoadingState v-if="busy && !list" />
      <template v-if="summary">
        <div class="metrics-grid activity-summary" aria-label="Resumen del período">
          <template v-if="kind === 'steps'">
            <article class="metric-card"><p>PASOS REGISTRADOS</p><strong class="metric-value">{{ formatNumber(summary.steps.total_steps) }}</strong><small>{{ summary.steps.recorded_days }} días registrados</small></article>
            <article class="metric-card"><p>MEDIA POR DÍA REGISTRADO</p><strong class="metric-value">{{ formatNumber(summary.steps.average_steps) }}</strong><small>Solo días con registro, incluidos ceros</small></article>
          </template>
          <template v-else-if="kind === 'cardio'">
            <article class="metric-card"><p>SESIONES DE CARDIO</p><strong class="metric-value">{{ summary.cardio.sessions }}</strong><small>Registradas manualmente</small></article>
            <article class="metric-card"><p>TIEMPO REGISTRADO</p><strong class="metric-value">{{ formatNumber(summary.cardio.total_duration_seconds === null ? null : summary.cardio.total_duration_seconds / 60) }} <small>min</small></strong></article>
            <article class="metric-card"><p>DISTANCIA REGISTRADA</p><strong class="metric-value">{{ formatNumber(toDisplay(summary.cardio.total_distance_km, 'km', unitSystem)) }} <small>{{ displayUnit('km', unitSystem) }}</small></strong><small>{{ summary.cardio.known_distance_sessions }} sesiones con distancia de {{ summary.cardio.sessions }}</small></article>
          </template>
          <template v-else>
            <article class="metric-card"><p>REGISTROS DE SUEÑO</p><strong class="metric-value">{{ summary.sleep.logs }}</strong><small>{{ summary.sleep.recorded_days }} días con registro</small></article>
            <article class="metric-card"><p>HORAS REGISTRADAS</p><strong class="metric-value">{{ formatNumber(summary.sleep.total_duration_seconds === null ? null : summary.sleep.total_duration_seconds / 3600) }} <small>h</small></strong></article>
            <article class="metric-card"><p>MEDIA POR DÍA REGISTRADO</p><strong class="metric-value">{{ formatNumber(summary.sleep.average_hours_per_recorded_day) }} <small>h</small></strong><small>Incluye siestas y períodos que terminan ese día</small></article>
          </template>
        </div>
        <section v-if="hasRecords" class="panel chart-panel"><h2>{{ currentTab.label }} por día</h2><ActivityChart :days="summary.series" :kind="kind" /><p class="small muted">Los días sin registro son huecos. No se sustituyen por cero ni se conectan.</p></section>
      </template>
      <section v-if="list?.data.length" class="panel" aria-labelledby="activity-history-heading">
        <h2 id="activity-history-heading">Histórico de {{ currentTab.label.toLowerCase() }}</h2>
        <div class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Histórico de actividad"><table><thead><tr><th>{{ kind === 'steps' ? 'Fecha' : 'Horario' }}</th><th>Registro</th><th>Fuente</th><th>Acciones</th></tr></thead><tbody><tr v-for="record in list.data" :key="record.id">
          <td><template v-if="'logged_on' in record">{{ calendarDate(record.logged_on) }}</template><template v-else>{{ dateTime(record.started_at) }}<template v-if="'ended_at' in record"><br />→ {{ dateTime(record.ended_at) }}</template></template></td>
          <td><template v-if="'steps' in record"><strong>{{ formatNumber(record.steps) }} pasos</strong></template><template v-else-if="'activity_type' in record"><strong>{{ cardioTypes[record.activity_type] }}</strong><small>{{ formatNumber(record.duration_seconds / 60) }} min · {{ formatNumber(toDisplay(record.distance_km, 'km', unitSystem)) }} {{ displayUnit('km', unitSystem) }}</small><small>Pulso medio: {{ formatNumber(record.average_heart_rate) }} lpm · máximo: {{ formatNumber(record.maximum_heart_rate) }} lpm</small></template><template v-else><strong>{{ formatNumber(record.duration_seconds / 3600) }} h</strong><small>Calidad: {{ record.quality === null ? 'sin indicar' : `${record.quality}/5 · ${sleepQualities[record.quality]}` }}</small></template><small v-if="record.notes" class="notes">{{ record.notes }}</small></td>
          <td>Manual</td><td><div class="row"><button type="button" class="text-button" :disabled="busy" @click="openForm(record)">Editar</button><button type="button" class="text-button danger" :disabled="busy" @click="remove(record)">Eliminar</button></div></td>
        </tr></tbody></table></div>
        <PaginationControls :page="list.meta.current_page" :last="list.meta.last_page" :total="list.meta.total" @change="changePage" />
      </section>
      <EmptyState v-else-if="!busy && !error" :title="`Sin registros de ${currentTab.label.toLowerCase()} en este período`" description="Añade un registro manual o cambia el intervalo para consultar tu histórico." />
    </section>
    <section class="panel activity-methodology"><h2>Sobre estos datos</h2><p>Los pasos conservan su fecha original. El cardio cuenta en el día de inicio y el sueño en el día de finalización, según tu zona horaria. El tiempo de sueño se calcula entre ambos instantes, incluidos cambios de horario.</p><p>Los totales describen únicamente tus registros. Una distancia desconocida impide presentar una suma completa. Los períodos de sueño superpuestos se suman tal como los has registrado; revísalos para evitar duplicidades.</p><p class="small muted">Fuente manual. La calidad del sueño es tu valoración personal. No se estima gasto energético ni se generan recomendaciones.</p></section>
    <UButton v-if="error" color="gray" :loading="busy" @click="run(fetchAll)">Reintentar</UButton>
  </div>
</template>
