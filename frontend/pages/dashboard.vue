<script setup lang="ts">
import type { Dashboard, Envelope } from '~/types/api'
import { fields, formatNumber, rangeQuery, measurementDate } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
const api = useApi()
const { timezone, unitSystem } = useAuth()
const { date, dateFormat } = useDates()
const { busy, error, run } = useTask()
const data = ref<Dashboard>()
const range = ref(0)
const initialRange = new URLSearchParams(rangeQuery(30, timezone.value).slice(1))
const custom = reactive({ from: initialRange.get('from') ?? '', to: initialRange.get('to') ?? '' })
const appliedCustom = ref({ ...custom })
const metric = ref('weight_kg')
const ranges = [
  { value: 7, label: '7 días' },
  { value: 30, label: '30 días' },
  { value: 90, label: '90 días' },
  { value: 183, label: '6 meses' },
  { value: 365, label: '12 meses' },
  { value: 0, label: 'Todo' },
  { value: -1, label: 'Custom' },
]
const cards = fields.slice(0, 4)
const query = () => range.value === -1
  ? `?${new URLSearchParams(appliedCustom.value)}` : rangeQuery(range.value, timezone.value)
const load = () =>
  run(async () => {
    data.value = (
      await api.request<Envelope<Dashboard>>(
        `/dashboard${query()}`,
      )
    ).data
  })
onMounted(load)
watch(range, load)
async function applyCustom() {
  if (!custom.from || !custom.to || custom.from > custom.to) {
    await run(() => { throw new Error('Selecciona un intervalo válido: Desde debe ser anterior o igual a Hasta.') })
    return
  }
  appliedCustom.value = { ...custom }
  await load()
}
</script>
<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">UNA VISIÓN CON PERSPECTIVA</p>
        <h1>Tu evolución</h1>
        <p class="muted">Cada registro es una parte de tu historia.</p>
      </div>
      <UButton to="/body?new=1" size="lg">+ Nueva medición</UButton>
    </div>
    <ErrorNotice :error="error" />
    <div class="range-tabs" aria-label="Período del gráfico">
      <button
        v-for="item in ranges"
        :key="item.value"
        :aria-pressed="range === item.value"
          :disabled="busy"
        @click="range = item.value"
      >
        {{ item.label }}
      </button>
    </div>
    <form v-if="range === -1" class="panel custom-range" aria-label="Período personalizado" @submit.prevent="applyCustom">
      <DateInput v-model="custom.from" label="Desde" required :max="custom.to" />
      <DateInput v-model="custom.to" label="Hasta" required :min="custom.from" />
      <UButton type="submit" :loading="busy">Aplicar período</UButton>
    </form>
    <LoadingState v-if="busy" /><template v-else-if="data?.latest"
      ><div class="metrics-grid">
        <MetricCard
          v-for="field in cards"
          :key="field.key"
          :label="field.label"
          :metric="data.latest.metrics[field.key]"
          :difference="data.differences?.[field.key]"
          :date="data.latest.time_precision === 'date' ? measurementDate(data.latest, timezone, dateFormat) : date(data.latest.measured_at)"
          :unit-system="unitSystem"
        />
      </div>
      <section class="panel chart-panel">
        <div class="section-heading">
          <div>
            <h2>Tendencia corporal</h2>
            <p class="muted">{{ data.count }} registros en el período</p>
          </div>
          <label class="compact-label"
            >Métrica<select v-model="metric">
              <option
                v-for="field in fields"
                :key="field.key"
                :value="field.key"
              >
                {{ field.label }} ({{ displayUnit(field.unit, unitSystem) }})
              </option>
            </select></label
          >
        </div>
        <TrendChart
          :points="data.series"
          :metric-key="metric"
          :timezone="timezone"
          :unit-system="unitSystem"
        />
      </section>
      <div class="dashboard-bottom">
        <section class="panel">
          <p class="eyebrow">ÚLTIMO REGISTRO</p>
          <h2>{{ data.latest.time_precision === 'date' ? measurementDate(data.latest, timezone, dateFormat) : date(data.latest.measured_at) }}</h2>
          <p class="muted">
            Consulta los valores y su procedencia en tu histórico.
          </p>
          <NuxtLink class="text-link" to="/body">Ver mis mediciones →</NuxtLink>
        </section>
        <section class="panel">
          <p class="eyebrow">OBJETIVOS ACTIVOS</p>
          <template v-if="data.active_goals.length"
            ><div
              v-for="goal in data.active_goals.slice(0, 2)"
              :key="goal.id"
              class="goal-summary"
            >
              <h2>{{ goal.title }}</h2>
              <p>
                {{ formatNumber(toDisplay(goal.progress.current_value, goal.unit, unitSystem)) }} /
                {{ formatNumber(toDisplay(goal.target_value, goal.unit, unitSystem)) }} {{ displayUnit(goal.unit, unitSystem) }}
              </p>
              <progress
                :value="goal.progress.bar_percent || 0"
                max="100"
                :aria-label="goal.title"
              /><small class="muted">{{
                goal.progress.percent == null
                  ? 'Sin registros desde el inicio'
                  : `${formatNumber(goal.progress.percent)} % del recorrido`
              }}</small>
            </div></template
          >
          <p v-else class="muted">Aún no tienes un objetivo activo.</p>
          <NuxtLink class="text-link" to="/goals"
            >Gestionar objetivos →</NuxtLink
          >
        </section>
      </div></template
    ><EmptyState
      v-else-if="!error"
      title="Tu historia empieza con un registro"
      description="No hay mediciones en este período. Añade una o amplía el intervalo."
      ><UButton to="/body?new=1">Registrar medición</UButton></EmptyState
    ><button v-if="error" @click="load">Reintentar</button>
  </div>
</template>
