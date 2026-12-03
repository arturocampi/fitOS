<script setup lang="ts">
import type { Goal, Page } from '~/types/api'
import { fields, formatNumber, localDateTime } from '~/services/measurements'
import { displayUnit, toCanonical, toDisplay } from '~/services/units'
const api = useApi()
const { calendarDate } = useDates()
const { timezone, unitSystem } = useAuth()
const { busy, error, run } = useTask()
const list = ref<Page<Goal>>()
const page = ref(1)
const showForm = ref(false)
const editing = ref<number | null>(null)
const defaults = () => ({
  title: '',
  metric_key: 'weight_kg',
  start_value: '',
  target_value: '',
  start_date: localDateTime(new Date().toISOString(), timezone.value).slice(
    0,
    10,
  ),
  target_date: '',
  status: 'active',
})
const form = reactive(defaults())
const states: Record<string, string> = {
  active: 'Activo',
  paused: 'En pausa',
  completed: 'Completado',
}
const metricUnit = (key: string) => fields.find((field) => field.key === key)?.unit ?? ''
const shown = (value: number | null, key: string) => toDisplay(value, metricUnit(key), unitSystem.value)
async function fetchList() {
  list.value = await api.request<Page<Goal>>(`/goals?page=${page.value}`)
}
const load = () => run(fetchList)
function edit(goal?: Goal) {
  editing.value = goal?.id || null
  Object.assign(
    form,
    goal
      ? {
          title: goal.title,
          metric_key: goal.metric_key,
          start_value: String(shown(goal.start_value, goal.metric_key)),
          target_value: String(shown(goal.target_value, goal.metric_key)),
          start_date: goal.start_date,
          target_date: goal.target_date || '',
          status: goal.status,
        }
      : defaults(),
  )
  showForm.value = true
}
async function save() {
  await run(async () => {
    await api.request(
      editing.value ? `/goals/${editing.value}` : '/goals',
      editing.value ? 'PATCH' : 'POST',
      {
        ...form,
        start_value: toCanonical(Number(form.start_value), metricUnit(form.metric_key), unitSystem.value),
        target_value: toCanonical(Number(form.target_value), metricUnit(form.metric_key), unitSystem.value),
        target_date: form.target_date || null,
      },
    )
    showForm.value = false
    await fetchList()
  })
}
async function remove(goal: Goal) {
  if (confirm(`¿Eliminar el objetivo «${goal.title}»?`))
    await run(async () => {
      await api.request(`/goals/${goal.id}`, 'DELETE')
      await fetchList()
    })
}
onMounted(load)
function changePage(value: number) { page.value = value; load() }
</script>
<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">TU DIRECCIÓN</p>
        <h1>Objetivos</h1>
        <p class="muted">Define un destino y observa el recorrido.</p>
      </div>
      <UButton @click="edit()">+ Nuevo objetivo</UButton>
    </div>
    <ErrorNotice :error="error" />
    <form v-if="showForm" class="panel form-panel" @submit.prevent="save">
      <h2>{{ editing ? 'Editar objetivo' : 'Nuevo objetivo' }}</h2>
      <div class="form-grid">
        <label
          >Título<input v-model="form.title" required maxlength="150" /></label
        ><label
          >Métrica<select v-model="form.metric_key">
            <option v-for="field in fields" :key="field.key" :value="field.key">
              {{ field.label }} ({{ displayUnit(field.unit, unitSystem) }})
            </option>
          </select></label
        ><label
          >Valor inicial<input
            v-model="form.start_value"
            type="number"
            step="0.01"
            required /></label
        ><label
          >Valor objetivo<input
            v-model="form.target_value"
            type="number"
            step="0.01"
            required /></label
        ><DateInput
            v-model="form.start_date"
            label="Fecha de inicio"
            required />
        <DateInput
            v-model="form.target_date"
            label="Fecha objetivo (opcional)"
            :min="form.start_date" />
        <label
          >Estado<select v-model="form.status">
            <option v-for="(label, key) in states" :key="key" :value="key">
              {{ label }}
            </option>
          </select></label
        >
      </div>
      <p class="muted small">
        El progreso utiliza la última lectura registrada desde el inicio. Tú
        confirmas cualquier cambio de estado.
      </p>
      <div class="row">
        <UButton type="submit" :loading="busy">{{
          editing ? 'Confirmar cambios' : 'Guardar objetivo'
        }}</UButton
        ><UButton color="gray" variant="ghost" @click="showForm = false"
          >Cancelar</UButton
        >
      </div>
    </form>
    <LoadingState v-if="busy" /><template v-else-if="list?.data.length"
      ><div class="goals-grid">
        <article v-for="goal in list.data" :key="goal.id" class="panel">
          <div class="section-heading">
            <span class="badge">{{ states[goal.status] }}</span
            ><span class="muted small">{{
              fields.find((f) => f.key === goal.metric_key)?.label
            }}</span>
          </div>
          <h2>{{ goal.title }}</h2>
          <div class="goal-values">
            <strong
              >{{ formatNumber(shown(goal.progress.current_value, goal.metric_key)) }}
              <small>{{ displayUnit(goal.unit, unitSystem) }}</small></strong
            ><span class="muted"
              >Objetivo: {{ formatNumber(shown(goal.target_value, goal.metric_key)) }}
              {{ displayUnit(goal.unit, unitSystem) }}</span
            >
          </div>
          <progress
            :value="goal.progress.bar_percent || 0"
            max="100"
            :aria-label="goal.title"
          />
          <p>
            {{
              goal.progress.percent == null
                ? 'Sin mediciones desde el inicio del objetivo.'
                : `${formatNumber(goal.progress.percent)} % del recorrido`
            }}
          </p>
          <p class="small muted">
            Inicio: {{ calendarDate(goal.start_date) }} ·
            {{ formatNumber(shown(goal.start_value, goal.metric_key)) }} {{ displayUnit(goal.unit, unitSystem)
            }}<template v-if="goal.target_date"
              ><br />Fecha objetivo: {{ calendarDate(goal.target_date) }}</template
            >
          </p>
          <div class="row">
            <button class="text-button" @click="edit(goal)">Editar</button
            ><button class="text-button danger" @click="remove(goal)">
              Eliminar
            </button>
          </div>
        </article>
      </div>
      <PaginationControls
        :page="list.meta.current_page"
        :last="list.meta.last_page"
        :total="list.meta.total"
        @change="changePage" /></template
    ><EmptyState
      v-else-if="!error"
      title="Un objetivo, a tu medida"
      description="Crea una meta cuantificable de peso, grasa o perímetros. Tú eliges el ritmo."
    />
  </div>
</template>
