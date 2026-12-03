<script setup lang="ts">
import type {
  Envelope,
  Exercise,
  Page,
  TrainingDay,
  TrainingPlan,
  WorkoutExercise,
  WorkoutSession,
  WorkoutSet,
} from '~/types/api'
import { equipmentOptions, muscleGroups } from '~/services/exercises'
import { displayUnit, toCanonical, toDisplay } from '~/services/units'

interface DayOption extends TrainingDay { planName: string }
interface SetDraft {
  set_type: WorkoutSet['set_type']
  load: string
  repetitions: string
  effort_type: '' | 'rir' | 'rpe'
  effort_value: string
  rest_seconds: string
  is_completed: boolean
  notes: string
}

const api = useApi()
const route = useRoute()
const { user } = useAuth()
const { busy, error, run } = useTask()
const list = ref<Page<WorkoutSession>>()
const plans = ref<TrainingPlan[]>([])
const exercises = ref<Exercise[]>([])
const current = ref<WorkoutSession | null>(null)
const selectedDayId = ref('')
const selectedExerciseId = ref('')
const sessionNotes = ref('')
const filter = ref<'all' | WorkoutSession['status']>('all')
const page = ref(1)
const savedSetId = ref<number | null>(null)
const drafts = reactive<Record<number, SetDraft>>({})
const startRequestId = ref(crypto.randomUUID())
const unitSystem = computed(() => user.value?.profile.unit_system ?? 'metric')
const dayOptions = computed<DayOption[]>(() => plans.value.flatMap(plan =>
  plan.days.map(day => ({ ...day, planName: plan.name })),
))
const editable = computed(() => current.value?.status === 'in_progress')
const statusLabels: Record<WorkoutSession['status'], string> = {
  in_progress: 'En curso',
  completed: 'Completado',
  cancelled: 'Cancelado',
}
const setTypeLabels: Record<WorkoutSet['set_type'], string> = {
  warmup: 'Calentamiento',
  working: 'Trabajo',
  drop: 'Drop set',
  failure: 'Al fallo',
}

const { dateTime: date } = useDates()

function initialiseDrafts(session: WorkoutSession) {
  for (const exercise of session.workout_exercises) {
    for (const set of exercise.sets) {
      drafts[set.id] = {
        set_type: set.set_type,
        load: set.load_kg == null ? '' : String(Number(toDisplay(set.load_kg, 'kg', unitSystem.value)?.toFixed(2))),
        repetitions: set.repetitions == null ? '' : String(set.repetitions),
        effort_type: set.effort_type ?? '',
        effort_value: set.effort_value == null ? '' : String(set.effort_value),
        rest_seconds: set.rest_seconds == null ? '' : String(set.rest_seconds),
        is_completed: set.is_completed,
        notes: set.notes ?? '',
      }
    }
  }
}

function useSession(session: WorkoutSession) {
  current.value = session
  sessionNotes.value = session.notes ?? ''
  initialiseDrafts(session)
}

function replaceSession(session: WorkoutSession) {
  const rows = list.value?.data
  const index = rows?.findIndex(item => item.id === session.id) ?? -1
  if (rows && index >= 0) rows[index] = session
  else if (rows) rows.unshift(session)
  useSession(session)
}

async function fetchList() {
  const query = new URLSearchParams({ page: String(page.value), status: filter.value })
  list.value = await api.request<Page<WorkoutSession>>(`/training/sessions?${query}`)
  if (current.value) {
    const refreshed = list.value.data.find(session => session.id === current.value?.id)
    if (refreshed) useSession(refreshed)
  } else {
    const active = list.value.data.find(session => session.status === 'in_progress')
    if (active) useSession(active)
  }
}

async function load() {
  const [planResponse, exerciseRows] = await Promise.all([
    api.request<Envelope<TrainingPlan[]>>('/training/plans'),
    api.all<Exercise>('/training/exercises?status=active'),
    fetchList(),
  ])
  plans.value = planResponse.data
  exercises.value = exerciseRows
  const requestedDay = Number(route.query.day_id)
  if (requestedDay && dayOptions.value.some(day => day.id === requestedDay)) {
    selectedDayId.value = String(requestedDay)
  }
  selectedExerciseId.value = String(exercises.value[0]?.id ?? '')
}

async function startSession() {
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>('/training/sessions', 'POST', {
      client_request_id: startRequestId.value,
      training_day_id: selectedDayId.value ? Number(selectedDayId.value) : null,
      started_at: new Date().toISOString(),
    })
    await fetchList()
    replaceSession(response.data)
    startRequestId.value = crypto.randomUUID()
    document.querySelector('#active-workout')?.scrollIntoView({ behavior: 'smooth' })
  })
}

async function saveSessionNotes() {
  if (!current.value) return
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(`/training/sessions/${current.value!.id}`, 'PATCH', {
      notes: sessionNotes.value || null,
    })
    replaceSession(response.data)
  })
}

async function saveSet(set: WorkoutSet) {
  const draft = drafts[set.id]
  if (!draft) return
  await run(async () => {
    const canonicalLoad = draft.load === '' ? null : toCanonical(Number(draft.load), 'kg', unitSystem.value)
    const response = await api.request<Envelope<WorkoutSession>>(`/training/workout-sets/${set.id}`, 'PATCH', {
      set_type: draft.set_type,
      load_kg: canonicalLoad,
      repetitions: draft.repetitions === '' ? null : Number(draft.repetitions),
      effort_type: draft.effort_type || null,
      effort_value: draft.effort_value === '' ? null : Number(draft.effort_value),
      rest_seconds: draft.rest_seconds === '' ? null : Number(draft.rest_seconds),
      is_completed: draft.is_completed,
      notes: draft.notes || null,
    })
    replaceSession(response.data)
    savedSetId.value = set.id
    window.setTimeout(() => { if (savedSetId.value === set.id) savedSetId.value = null }, 1800)
  })
}

async function addSet(exercise: WorkoutExercise) {
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(`/training/workout-exercises/${exercise.id}/sets`, 'POST', {
      client_request_id: crypto.randomUUID(),
      set_type: 'working',
    })
    replaceSession(response.data)
  })
}

async function removeSet(set: WorkoutSet) {
  if (!confirm(`¿Eliminar la serie ${set.position}?`)) return
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(`/training/workout-sets/${set.id}`, 'DELETE')
    replaceSession(response.data)
  })
}

async function addExercise() {
  if (!current.value || !selectedExerciseId.value) return
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(`/training/sessions/${current.value!.id}/exercises`, 'POST', {
      client_request_id: crypto.randomUUID(),
      exercise_id: Number(selectedExerciseId.value),
    })
    replaceSession(response.data)
  })
}

async function removeExercise(exercise: WorkoutExercise) {
  if (!confirm(`¿Quitar «${exercise.name}» y todas sus series de esta sesión?`)) return
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(`/training/workout-exercises/${exercise.id}`, 'DELETE')
    replaceSession(response.data)
  })
}

async function sessionAction(action: 'complete' | 'cancel' | 'reopen') {
  if (!current.value) return
  const question = action === 'complete'
    ? '¿Finalizar el entrenamiento? Después quedará bloqueado.'
    : action === 'cancel'
      ? '¿Cancelar este entrenamiento? Los datos guardados se conservarán.'
      : '¿Reabrir este entrenamiento para editar sus datos?'
  if (!confirm(question)) return
  await run(async () => {
    const response = await api.request<Envelope<WorkoutSession>>(
      `/training/sessions/${current.value!.id}/${action}`,
      'POST',
      action === 'reopen' ? { reopen_confirmed: true } : undefined,
    )
    replaceSession(response.data)
    await fetchList()
  })
}

async function removeSession(session: WorkoutSession) {
  if (!confirm('¿Eliminar definitivamente este registro de entrenamiento?')) return
  await run(async () => {
    await api.request(`/training/sessions/${session.id}`, 'DELETE')
    if (current.value?.id === session.id) current.value = null
    await fetchList()
  })
}

function changeFilter() {
  page.value = 1
  run(fetchList)
}

function changePage(value: number) {
  page.value = value
  run(fetchList)
}

watch(unitSystem, () => { if (current.value) initialiseDrafts(current.value) })
onMounted(() => run(load))
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">ENTRENAMIENTO · EJECUCIÓN</p>
        <h1>Entrenar</h1>
        <p class="muted">Registra exactamente las series, repeticiones y cargas que realizas.</p>
      </div>
      <UButton to="/training/progress" color="gray">Ver progreso</UButton>
    </div>
    <ErrorNotice :error="error" />

    <section class="panel workout-starter">
      <div>
        <h2>Nueva sesión</h2>
        <p class="muted">Parte de un día planificado o empieza una sesión libre.</p>
      </div>
      <form @submit.prevent="startSession">
        <label>Rutina y día
          <select v-model="selectedDayId">
            <option value="">Sesión libre</option>
            <option v-for="day in dayOptions" :key="day.id" :value="String(day.id)">{{ day.planName }} · {{ day.name }}</option>
          </select>
        </label>
        <UButton type="submit" :loading="busy">Iniciar entrenamiento</UButton>
      </form>
    </section>

    <LoadingState v-if="busy && !list" />

    <section v-if="current" id="active-workout" class="workout-session">
      <div class="panel workout-session-header">
        <div>
          <div class="row"><span class="badge" :class="`status-${current.status}`">{{ statusLabels[current.status] }}</span><span class="muted small">{{ date(current.started_at) }}</span></div>
          <h2>{{ current.day_name || 'Sesión libre' }}</h2>
          <p v-if="current.plan_name" class="muted">{{ current.plan_name }}</p>
        </div>
        <div class="row">
          <UButton v-if="editable" @click="sessionAction('complete')">Finalizar</UButton>
          <UButton v-if="editable" color="gray" variant="ghost" @click="sessionAction('cancel')">Cancelar sesión</UButton>
          <UButton v-else color="gray" @click="sessionAction('reopen')">Reabrir para editar</UButton>
        </div>
      </div>

      <article v-for="exercise in current.workout_exercises" :key="exercise.id" class="panel workout-exercise">
        <div class="section-heading workout-exercise-heading">
          <div>
            <p class="eyebrow">EJERCICIO {{ exercise.position }}</p>
            <h2>{{ exercise.name }}</h2>
            <p class="muted small">{{ muscleGroups[exercise.primary_muscle_group] || exercise.primary_muscle_group }} · {{ equipmentOptions[exercise.equipment] || exercise.equipment }}</p>
          </div>
          <button v-if="editable" class="text-button danger" @click="removeExercise(exercise)">Quitar ejercicio</button>
        </div>
        <div v-if="exercise.planned_sets" class="target-summary" aria-label="Objetivo planificado">
          <span><strong>{{ exercise.planned_sets }}</strong> series</span>
          <span><strong>{{ exercise.planned_reps_min }}<template v-if="exercise.planned_reps_max !== exercise.planned_reps_min">–{{ exercise.planned_reps_max }}</template></strong> reps</span>
          <span><strong>{{ exercise.planned_load_kg == null ? '—' : `${Number(toDisplay(exercise.planned_load_kg, 'kg', unitSystem)?.toFixed(2))} ${displayUnit('kg', unitSystem)}` }}</strong> carga objetivo</span>
          <span><strong>{{ exercise.planned_rest_seconds ?? '—' }}</strong> s descanso</span>
        </div>

        <div v-if="exercise.sets.length" class="workout-set-list">
          <form v-for="set in exercise.sets" :key="set.id" class="workout-set" :class="{ completed: drafts[set.id]?.is_completed }" @submit.prevent="saveSet(set)">
            <div class="set-number"><strong>{{ set.position }}</strong><span>Serie</span></div>
            <label>Tipo<select v-model="drafts[set.id]!.set_type" :disabled="!editable"><option v-for="(label, key) in setTypeLabels" :key="key" :value="key">{{ label }}</option></select></label>
            <label>Carga ({{ displayUnit('kg', unitSystem) }})<input v-model="drafts[set.id]!.load" type="number" min="0" step="0.01" :disabled="!editable" /></label>
            <label>Repeticiones<input v-model="drafts[set.id]!.repetitions" type="number" min="1" max="10000" :required="drafts[set.id]!.is_completed" :disabled="!editable" /></label>
            <label>Esfuerzo<select v-model="drafts[set.id]!.effort_type" :disabled="!editable"><option value="">Sin indicar</option><option value="rir">RIR</option><option value="rpe">RPE</option></select></label>
            <label>Valor<input v-model="drafts[set.id]!.effort_value" type="number" min="0" :max="drafts[set.id]!.effort_type === 'rir' ? 5 : 10" step="0.5" :disabled="!editable || !drafts[set.id]!.effort_type" /></label>
            <label>Descanso (s)<input v-model="drafts[set.id]!.rest_seconds" type="number" min="0" max="86400" :disabled="!editable" /></label>
            <label class="set-completed"><input v-model="drafts[set.id]!.is_completed" type="checkbox" :disabled="!editable" /> Realizada</label>
            <div v-if="editable" class="set-actions">
              <UButton type="submit" size="sm" :loading="busy">Guardar</UButton>
              <span v-if="savedSetId === set.id" class="saved-message" role="status">Guardada</span>
              <button type="button" class="text-button danger" @click="removeSet(set)">Eliminar</button>
            </div>
          </form>
        </div>
        <p v-else class="muted">Este ejercicio no tiene series.</p>
        <UButton v-if="editable" color="gray" @click="addSet(exercise)">+ Añadir serie</UButton>
      </article>

      <section v-if="editable" class="panel add-workout-exercise">
        <h2>Añadir ejercicio</h2>
        <form @submit.prevent="addExercise">
          <label>Ejercicio<select v-model="selectedExerciseId" required><option v-for="exercise in exercises" :key="exercise.id" :value="String(exercise.id)">{{ exercise.name }} · {{ muscleGroups[exercise.primary_muscle_group] }}</option></select></label>
          <UButton type="submit" :disabled="!exercises.length" :loading="busy">Añadir</UButton>
        </form>
        <p v-if="!exercises.length" class="small muted">No hay ejercicios activos en tu biblioteca.</p>
      </section>

      <section class="panel session-notes">
        <label>Notas de la sesión<textarea v-model="sessionNotes" rows="3" maxlength="5000" :disabled="!editable" /></label>
        <UButton v-if="editable" color="gray" :loading="busy" @click="saveSessionNotes">Guardar notas</UButton>
      </section>
    </section>

    <section class="history-section">
      <div class="section-heading">
        <div><p class="eyebrow">HISTORIAL</p><h2>Sesiones registradas</h2></div>
        <label>Estado<select v-model="filter" @change="changeFilter"><option value="all">Todos</option><option value="in_progress">En curso</option><option value="completed">Completados</option><option value="cancelled">Cancelados</option></select></label>
      </div>
      <div v-if="list?.data.length" class="history-list">
        <article v-for="session in list.data" :key="session.id" class="panel" :class="{ selected: current?.id === session.id }">
          <button class="history-open" @click="useSession(session)">
            <span class="badge" :class="`status-${session.status}`">{{ statusLabels[session.status] }}</span>
            <strong>{{ session.day_name || 'Sesión libre' }}</strong>
            <span class="muted">{{ session.plan_name || 'Sin rutina' }} · {{ date(session.started_at) }}</span>
            <span>{{ session.workout_exercises.length }} ejercicios · {{ session.workout_exercises.reduce((total, exercise) => total + exercise.sets.filter(set => set.is_completed).length, 0) }} series realizadas</span>
          </button>
          <button class="text-button danger" @click="removeSession(session)">Eliminar</button>
        </article>
      </div>
      <EmptyState v-else-if="list && !error" title="Sin sesiones" description="Inicia un entrenamiento para comenzar tu historial." />
      <PaginationControls v-if="list" :page="list.meta.current_page" :last="list.meta.last_page" :total="list.meta.total" @change="changePage" />
    </section>
  </div>
</template>
