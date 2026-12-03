<script setup lang="ts">
import type { Measurement, Page, Envelope, Comparison } from '~/types/api'
import { fields, formatNumber, sources, kinds, displayedMetric, measurementDate } from '~/services/measurements'
const api = useApi()
const { timezone, unitSystem } = useAuth()
const { dateFormat } = useDates()
const { busy, error, run } = useTask()
const list = ref<Page<Measurement>>()
const page = ref(1)
const from = ref('')
const to = ref('')
const showForm = ref(false)
const editing = ref<Measurement | null>(null)
const selected = ref<number[]>([])
const comparison = ref<Comparison>()
const detail = ref<Measurement>()
const detailPanel = ref<HTMLElement>()
async function showDetail(measurement: Measurement) {
  detail.value = measurement
  await nextTick()
  detailPanel.value?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })
  detailPanel.value?.focus({ preventScroll: true })
}
const date = (record: Measurement) => measurementDate(record, timezone.value, dateFormat.value)
async function fetchList() {
  const q = new URLSearchParams({
    page: String(page.value),
    ...(from.value ? { from: from.value } : {}),
    ...(to.value ? { to: to.value } : {}),
  })
  list.value = await api.request<Page<Measurement>>(`/measurements?${q}`)
}
const load = () => run(fetchList)
async function save(payload: unknown) {
  await run(async () => {
    await api.request(
      editing.value ? `/measurements/${editing.value.id}` : '/measurements',
      editing.value ? 'PATCH' : 'POST',
      payload,
    )
    showForm.value = false
    editing.value = null
    comparison.value = undefined
    detail.value = undefined
    await fetchList()
  })
}
function edit(m: Measurement) {
  editing.value = m
  showForm.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
async function remove(m: Measurement) {
  if (
    confirm(
      '¿Eliminar esta medición? Sus documentos quedarán pendientes de revisión.',
    )
  )
    await run(async () => {
      await api.request(`/measurements/${m.id}`, 'DELETE')
      selected.value = selected.value.filter((id) => id !== m.id)
      comparison.value = undefined
      detail.value = undefined
      await fetchList()
    })
}
function compare() {
  run(async () => {
    comparison.value = (
      await api.request<Envelope<Comparison>>(
        `/measurements/compare?first_id=${selected.value[0]}&second_id=${selected.value[1]}`,
      )
    ).data
  })
}
onMounted(() => {
  showForm.value = useRoute().query.new === '1'
  load()
})
function changePage(value: number) { page.value = value; load() }
function newMeasurement() { editing.value = null; showForm.value = true }
function clearFilters() { from.value = ''; to.value = ''; changePage(1) }
const shown = (value: number | null | undefined, unit: string) => displayedMetric(value, unit, unitSystem.value)
</script>
<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">REGISTRO CORPORAL</p>
        <h1>Mi cuerpo</h1>
        <p class="muted">Mediciones con fecha, contexto y procedencia.</p>
      </div>
      <UButton
        @click="newMeasurement"
        >+ Nueva medición</UButton
      >
    </div>
    <ErrorNotice :error="error" /><MeasurementForm
      v-if="showForm"
      :key="editing?.id || 'new'"
      :measurement="editing"
      :timezone="timezone"
      :unit-system="unitSystem"
      :busy="busy"
      @save="save"
      @cancel="showForm = false"
    />
    <form
      class="filters"
      @submit.prevent="changePage(1)"
    >
      <DateInput v-model="from" label="Desde" />
      <DateInput v-model="to" label="Hasta" />
      <UButton type="submit" color="gray">Filtrar</UButton
      ><UButton
        color="gray"
        variant="ghost"
        @click="clearFilters"
        >Limpiar</UButton
      >
    </form>
    <LoadingState v-if="busy" />
    <section v-else-if="list?.data.length" class="panel">
      <div class="section-heading">
        <h2>Histórico</h2>
        <UButton :disabled="selected.length !== 2" color="gray" @click="compare"
          >Comparar ({{ selected.length }}/2)</UButton
        >
      </div>
      <p class="small muted">
        Selecciona primero A y después B. El comparador muestra B − A.
      </p>
      <div class="table-scroll bounded-table-scroll measurement-history" tabindex="0" role="region" aria-label="Histórico de mediciones">
        <table>
          <thead>
            <tr>
              <th>Comparar</th>
              <th>Fecha</th>
              <th>Peso</th>
              <th>Grasa</th>
              <th>Músculo</th>
              <th>Origen</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in list.data" :key="m.id">
              <td>
                <input
                  v-model="selected"
                  type="checkbox"
                  :value="m.id"
                  :disabled="selected.length >= 2 && !selected.includes(m.id)"
                  :aria-label="`Comparar medición ${m.id}`"
                />
              </td>
              <td>{{ date(m) }}</td>
              <td>{{ formatNumber(shown(m.metrics.weight_kg?.value, 'kg').value) }} {{ shown(null, 'kg').unit }}</td>
              <td>{{ formatNumber(m.metrics.body_fat_percent?.value) }} %</td>
              <td>{{ formatNumber(shown(m.metrics.skeletal_muscle_kg?.value, 'kg').value) }} {{ shown(null, 'kg').unit }}</td>
              <td>
                <div class="measurement-origin">
                  <span class="badge">{{ sources[m.source_type] }}</span>
                  <NuxtLink v-for="doc in m.linked_documents ?? []" :key="doc.id" class="text-link linked-report-link" :to="`/imports?review=${doc.id}`">Revisar informe #{{ doc.id }}</NuxtLink>
                </div>
              </td>
              <td>
                <div class="row measurement-actions">
                  <button class="text-button" @click="showDetail(m)">
                    Detalle</button
                  ><button class="text-button" @click="edit(m)">Editar</button
                  ><button class="text-button danger" @click="remove(m)">
                    Eliminar
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationControls
        :page="list.meta.current_page"
        :last="list.meta.last_page"
        :total="list.meta.total"
        @change="changePage"
      />
    </section>
    <EmptyState
      v-else-if="!error"
      title="Aún no hay registros"
      description="Añade una medición o revisa los filtros de fecha."
    />
    <section v-if="detail" ref="detailPanel" class="panel detail-panel" tabindex="-1" aria-label="Detalle de la medición">
      <div class="section-heading">
        <h2>Medición del {{ date(detail) }}</h2>
        <button @click="detail = undefined">Cerrar detalle</button>
      </div>
      <p>Procedencia: {{ sources[detail.source_type] }}</p>
      <p v-for="doc in detail.linked_documents ?? []" :key="doc.id"><NuxtLink class="text-link" :to="`/imports?review=${doc.id}`">Leer PDF y completar campos vacíos del informe #{{ doc.id }} →</NuxtLink></p>
      <div class="detail-grid">
        <div v-for="(metric, key) in detail.metrics" :key="key">
          <span class="muted">{{
            fields.find((f) => f.key === key)?.label || 'IMC'
          }}</span
          ><strong>{{ formatNumber(shown(metric.value, metric.unit).value) }} {{ shown(null, metric.unit).unit }}</strong
          ><small>{{ kinds[metric.kind] }}</small>
        </div>
      </div>
      <p v-if="detail.notes" class="notes">{{ detail.notes }}</p>
    </section>
    <section v-if="comparison" class="panel detail-panel">
      <h2>Comparación de mediciones</h2>
      <p class="muted">
        A: {{ date(comparison.first) }} · B:
        {{ date(comparison.second) }}
      </p>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Métrica</th>
              <th>A</th>
              <th>B</th>
              <th>Diferencia B − A</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="field in fields" :key="field.key">
              <th>{{ field.label }}</th>
              <td>
                {{ formatNumber(shown(comparison.first.metrics[field.key]?.value, field.unit).value) }}
              </td>
              <td>
                {{ formatNumber(shown(comparison.second.metrics[field.key]?.value, field.unit).value) }}
              </td>
              <td>
                {{ formatNumber(shown(comparison.differences[field.key]?.absolute, field.unit).value) }}
                {{ shown(null, comparison.differences[field.key]?.unit === 'pp' ? 'pp' : field.unit).unit }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p class="muted small">
        La diferencia de grasa corporal se expresa en puntos porcentuales (pp).
        Las estimaciones no permiten diagnosticar cambios musculares.
      </p>
    </section>
  </div>
</template>
