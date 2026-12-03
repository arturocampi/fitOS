<script setup lang="ts">
import type {
  Envelope,
  Exercise,
  PlannedExercise,
  TrainingDay,
  TrainingPlan,
} from '~/types/api'
import { equipmentOptions, muscleGroups } from '~/services/exercises'
import { displayUnit, toCanonical, toDisplay } from '~/services/units'

const api = useApi()
const { user } = useAuth()
const { busy, error, run } = useTask()
const plans = ref<TrainingPlan[]>([])
const exercises = ref<Exercise[]>([])
const selectedId = ref<number | null>(null)
const showPlanForm = ref(false)
const editingPlan = ref<TrainingPlan | null>(null)
const addingToDay = ref<TrainingDay | null>(null)
const editingPlanned = ref<PlannedExercise | null>(null)
const newDayName = ref('')
const unitSystem = computed(() => user.value?.profile.unit_system ?? 'metric')
const selected = computed(() => plans.value.find((plan) => plan.id === selectedId.value) ?? null)
const planForm = reactive({ name: '', description: '', status: 'draft' })
const exerciseForm = reactive({
  exercise_id: '',
  target_sets: 3,
  target_reps_min: 8,
  target_reps_max: 12,
  target_load: '',
  effort_type: '',
  target_effort: '',
  rest_seconds: 90,
  notes: '',
})
const statuses: Record<string, string> = { draft: 'Borrador', active: 'Activo', archived: 'Archivado' }

async function load() {
  const [planResponse, exerciseRows] = await Promise.all([
    api.request<Envelope<TrainingPlan[]>>('/training/plans'),
    api.all<Exercise>('/training/exercises?status=active'),
  ])
  plans.value = planResponse.data
  exercises.value = exerciseRows
  if (!plans.value.some((plan) => plan.id === selectedId.value)) {
    selectedId.value = plans.value[0]?.id ?? null
  }
}

function replacePlan(plan: TrainingPlan) {
  const index = plans.value.findIndex((item) => item.id === plan.id)
  if (index === -1) plans.value.push(plan)
  else plans.value[index] = plan
  selectedId.value = plan.id
}

function openPlan(plan?: TrainingPlan) {
  editingPlan.value = plan ?? null
  Object.assign(planForm, {
    name: plan?.name ?? '',
    description: plan?.description ?? '',
    status: plan?.status ?? 'draft',
  })
  showPlanForm.value = true
}

async function savePlan() {
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(
      editingPlan.value ? `/training/plans/${editingPlan.value.id}` : '/training/plans',
      editingPlan.value ? 'PATCH' : 'POST',
      { ...planForm, description: planForm.description || null },
    )
    replacePlan(response.data)
    showPlanForm.value = false
  })
}

async function setStatus(status: string) {
  if (!selected.value) return
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(
      `/training/plans/${selected.value!.id}`,
      'PATCH',
      { status },
    )
    replacePlan(response.data)
  })
}

async function removePlan() {
  if (!selected.value || !confirm(`¿Eliminar definitivamente la rutina «${selected.value.name}»?`)) return
  await run(async () => {
    await api.request(`/training/plans/${selected.value!.id}`, 'DELETE')
    selectedId.value = null
    await load()
  })
}

async function addDay() {
  if (!selected.value || !newDayName.value.trim()) return
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(
      `/training/plans/${selected.value!.id}/days`,
      'POST',
      { name: newDayName.value },
    )
    replacePlan(response.data)
    newDayName.value = ''
  })
}

async function renameDay(day: TrainingDay) {
  const name = prompt('Nombre del día', day.name)?.trim()
  if (!name || name === day.name) return
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(`/training/days/${day.id}`, 'PATCH', { name })
    replacePlan(response.data)
  })
}

async function removeDay(day: TrainingDay) {
  if (!confirm(`¿Eliminar «${day.name}» y sus ejercicios planificados?`)) return
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(`/training/days/${day.id}`, 'DELETE')
    replacePlan(response.data)
  })
}

function openExercise(day: TrainingDay, planned?: PlannedExercise) {
  addingToDay.value = day
  editingPlanned.value = planned ?? null
  Object.assign(exerciseForm, {
    exercise_id: planned ? String(planned.exercise.id) : String(exercises.value[0]?.id ?? ''),
    target_sets: planned?.target_sets ?? 3,
    target_reps_min: planned?.target_reps_min ?? 8,
    target_reps_max: planned?.target_reps_max ?? 12,
    target_load: planned?.target_load_kg == null ? '' : String(toDisplay(planned.target_load_kg, 'kg', unitSystem.value)),
    effort_type: planned?.effort_type ?? '',
    target_effort: planned?.target_effort == null ? '' : String(planned.target_effort),
    rest_seconds: planned?.rest_seconds ?? 90,
    notes: planned?.notes ?? '',
  })
}

async function saveExercise() {
  if (!addingToDay.value) return
  await run(async () => {
    const load = exerciseForm.target_load === '' ? null : toCanonical(Number(exerciseForm.target_load), 'kg', unitSystem.value)
    const response = await api.request<Envelope<TrainingPlan>>(
      editingPlanned.value
        ? `/training/planned-exercises/${editingPlanned.value.id}`
        : `/training/days/${addingToDay.value!.id}/exercises`,
      editingPlanned.value ? 'PATCH' : 'POST',
      {
        exercise_id: Number(exerciseForm.exercise_id),
        target_sets: Number(exerciseForm.target_sets),
        target_reps_min: Number(exerciseForm.target_reps_min),
        target_reps_max: Number(exerciseForm.target_reps_max),
        target_load_kg: load,
        effort_type: exerciseForm.effort_type || null,
        target_effort: exerciseForm.target_effort === '' ? null : Number(exerciseForm.target_effort),
        rest_seconds: exerciseForm.rest_seconds === null ? null : Number(exerciseForm.rest_seconds),
        notes: exerciseForm.notes || null,
      },
    )
    replacePlan(response.data)
    addingToDay.value = null
    editingPlanned.value = null
  })
}

async function removeExercise(planned: PlannedExercise) {
  if (!confirm(`¿Quitar «${planned.exercise.name}» de este día?`)) return
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(`/training/planned-exercises/${planned.id}`, 'DELETE')
    replacePlan(response.data)
  })
}

async function reorder(endpoint: string, ids: number[]) {
  await run(async () => {
    const response = await api.request<Envelope<TrainingPlan>>(endpoint, 'PUT', { ids })
    replacePlan(response.data)
  })
}

function moveDay(index: number, change: number) {
  if (!selected.value) return
  const ids = selected.value.days.map((day) => day.id)
  ;[ids[index], ids[index + change]] = [ids[index + change]!, ids[index]!]
  reorder(`/training/plans/${selected.value.id}/days/reorder`, ids)
}

function moveExercise(day: TrainingDay, index: number, change: number) {
  const ids = day.planned_exercises.map((planned) => planned.id)
  ;[ids[index], ids[index + change]] = [ids[index + change]!, ids[index]!]
  reorder(`/training/days/${day.id}/exercises/reorder`, ids)
}

onMounted(() => run(load))
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">ENTRENAMIENTO · RUTINAS</p>
        <h1>Mis rutinas</h1>
        <p class="muted">Construye días reutilizables y define el objetivo de cada ejercicio.</p>
      </div>
      <UButton @click="openPlan()">+ Nueva rutina</UButton>
    </div>
    <ErrorNotice :error="error" />

    <form v-if="showPlanForm" class="panel form-panel" @submit.prevent="savePlan">
      <h2>{{ editingPlan ? 'Editar rutina' : 'Nueva rutina' }}</h2>
      <div class="form-grid">
        <label>Nombre<input v-model="planForm.name" required maxlength="150" /></label>
        <label>Estado<select v-model="planForm.status"><option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option></select></label>
      </div>
      <label>Descripción (opcional)<textarea v-model="planForm.description" rows="3" maxlength="5000" /></label>
      <div class="row"><UButton type="submit" :loading="busy">Guardar rutina</UButton><UButton color="gray" variant="ghost" @click="showPlanForm = false">Cancelar</UButton></div>
    </form>

    <LoadingState v-if="busy && !plans.length" />
    <template v-else-if="plans.length">
      <div class="plan-tabs" role="tablist" aria-label="Rutinas">
        <button v-for="plan in plans" :key="plan.id" role="tab" :aria-selected="selectedId === plan.id" @click="selectedId = plan.id">
          <strong>{{ plan.name }}</strong><small>{{ statuses[plan.status] }} · {{ plan.days.length }} días</small>
        </button>
      </div>

      <section v-if="selected" class="routine-builder">
        <div class="panel routine-header">
          <div><span class="badge">{{ statuses[selected.status] }}</span><h2>{{ selected.name }}</h2><p v-if="selected.description" class="muted">{{ selected.description }}</p></div>
          <div class="row">
            <UButton color="gray" @click="openPlan(selected)">Editar</UButton>
            <UButton v-if="selected.status !== 'active'" color="gray" @click="setStatus('active')">Activar</UButton>
            <UButton v-if="selected.status !== 'archived'" color="gray" variant="ghost" @click="setStatus('archived')">Archivar</UButton>
            <button class="text-button danger" @click="removePlan">Eliminar</button>
          </div>
        </div>

        <div v-for="(day, dayIndex) in selected.days" :key="day.id" class="panel training-day">
          <div class="section-heading">
            <div><p class="eyebrow">DÍA {{ dayIndex + 1 }}</p><h2>{{ day.name }}</h2></div>
            <div class="row order-actions">
              <NuxtLink class="button-link" :to="`/training/sessions?day_id=${day.id}`">Iniciar</NuxtLink>
              <button :disabled="dayIndex === 0" :aria-label="`Subir ${day.name}`" @click="moveDay(dayIndex, -1)">↑</button>
              <button :disabled="dayIndex === selected.days.length - 1" :aria-label="`Bajar ${day.name}`" @click="moveDay(dayIndex, 1)">↓</button>
              <button class="text-button" @click="renameDay(day)">Renombrar</button>
              <button class="text-button danger" @click="removeDay(day)">Eliminar día</button>
            </div>
          </div>

          <div v-if="day.planned_exercises.length" class="planned-list">
            <article v-for="(planned, index) in day.planned_exercises" :key="planned.id">
              <div class="planned-position">{{ index + 1 }}</div>
              <div class="planned-main"><strong>{{ planned.exercise.name }}</strong><small>{{ muscleGroups[planned.exercise.primary_muscle_group] }} · {{ equipmentOptions[planned.exercise.equipment] }}</small></div>
              <div class="prescription"><strong>{{ planned.target_sets }} × {{ planned.target_reps_min }}<template v-if="planned.target_reps_max !== planned.target_reps_min">–{{ planned.target_reps_max }}</template></strong><small>series × reps</small></div>
              <div class="prescription"><strong>{{ planned.target_load_kg == null ? 'Sin carga' : `${Number(toDisplay(planned.target_load_kg, 'kg', unitSystem)?.toFixed(2))} ${displayUnit('kg', unitSystem)}` }}</strong><small>carga objetivo</small></div>
              <div class="prescription"><strong>{{ planned.rest_seconds == null ? '—' : `${planned.rest_seconds} s` }}</strong><small>descanso</small></div>
              <div class="row order-actions">
                <button :disabled="index === 0" :aria-label="`Subir ${planned.exercise.name}`" @click="moveExercise(day, index, -1)">↑</button>
                <button :disabled="index === day.planned_exercises.length - 1" :aria-label="`Bajar ${planned.exercise.name}`" @click="moveExercise(day, index, 1)">↓</button>
                <button class="text-button" @click="openExercise(day, planned)">Editar</button>
                <button class="text-button danger" @click="removeExercise(planned)">Quitar</button>
              </div>
            </article>
          </div>
          <p v-else class="muted">Aún no hay ejercicios en este día.</p>
          <UButton color="gray" :disabled="!exercises.length" @click="openExercise(day)">+ Añadir ejercicio</UButton>
          <p v-if="!exercises.length" class="small muted">Crea primero un ejercicio activo en tu biblioteca.</p>
        </div>

        <form class="panel add-day" @submit.prevent="addDay">
          <label>Nuevo día<input v-model="newDayName" required maxlength="150" placeholder="Ej. Tren superior" /></label>
          <UButton type="submit" :loading="busy">Añadir día</UButton>
        </form>
      </section>
    </template>
    <EmptyState v-else-if="!error" title="Crea tu primera rutina" description="Añade un plan, organiza sus días y define series, repeticiones y carga por ejercicio."><UButton @click="openPlan()">Crear rutina</UButton></EmptyState>

    <div v-if="addingToDay" class="dialog-backdrop" @click.self="addingToDay = null">
      <form class="panel exercise-dialog" role="dialog" aria-modal="true" aria-labelledby="exercise-dialog-title" @submit.prevent="saveExercise">
        <h2 id="exercise-dialog-title">{{ editingPlanned ? 'Editar objetivo' : `Añadir a ${addingToDay.name}` }}</h2>
        <label>Ejercicio<select v-model="exerciseForm.exercise_id" required><option v-for="exercise in exercises" :key="exercise.id" :value="String(exercise.id)">{{ exercise.name }} · {{ muscleGroups[exercise.primary_muscle_group] }}</option></select></label>
        <div class="form-grid routine-fields">
          <label>Series<input v-model="exerciseForm.target_sets" type="number" min="1" max="100" required /></label>
          <label>Repeticiones mínimas<input v-model="exerciseForm.target_reps_min" type="number" min="1" max="1000" required /></label>
          <label>Repeticiones máximas<input v-model="exerciseForm.target_reps_max" type="number" min="1" max="1000" required /></label>
          <label>Carga objetivo ({{ displayUnit('kg', unitSystem) }}, opcional)<input v-model="exerciseForm.target_load" type="number" min="0" step="0.01" /></label>
          <label>Esfuerzo (opcional)<select v-model="exerciseForm.effort_type"><option value="">Sin objetivo</option><option value="rir">RIR</option><option value="rpe">RPE</option></select></label>
          <label>Valor de esfuerzo<input v-model="exerciseForm.target_effort" type="number" min="0" :max="exerciseForm.effort_type === 'rir' ? 5 : 10" step="0.5" :disabled="!exerciseForm.effort_type" /></label>
          <label>Descanso (segundos)<input v-model="exerciseForm.rest_seconds" type="number" min="0" max="86400" /></label>
        </div>
        <label>Notas (opcional)<textarea v-model="exerciseForm.notes" rows="2" maxlength="5000" /></label>
        <p class="small muted">La carga es un objetivo manual. FitOS no la incrementará ni modificará automáticamente.</p>
        <div class="row"><UButton type="submit" :loading="busy">Guardar en la rutina</UButton><UButton color="gray" variant="ghost" @click="addingToDay = null">Cancelar</UButton></div>
      </form>
    </div>
  </div>
</template>
