<script setup lang="ts">
import type { Exercise, Page } from '~/types/api'
import {
  equipmentOptions,
  equipmentIcons,
  exerciseDraft,
  exercisePayload,
  muscleIcons,
  muscleGroups,
  type ExerciseDraft,
} from '~/services/exercises'

const api = useApi()
const { busy, error, run } = useTask()
const list = ref<Page<Exercise>>()
const page = ref(1)
const showForm = ref(false)
const editing = ref<Exercise | null>(null)
const form = reactive<ExerciseDraft>(exerciseDraft())
const filters = reactive({
  q: '',
  status: 'active',
  muscle_group: '',
  equipment: '',
})

function query() {
  const params = new URLSearchParams({ page: String(page.value) })
  for (const [key, value] of Object.entries(filters)) {
    if (value) params.set(key, value)
  }
  return params.toString()
}

async function fetchList() {
  list.value = await api.request<Page<Exercise>>(
    '/training/exercises?' + query(),
  )
}

const load = () => run(fetchList)

function openForm(exercise?: Exercise) {
  editing.value = exercise ?? null
  Object.assign(form, exerciseDraft(exercise))
  showForm.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function save() {
  await run(async () => {
    await api.request(
      editing.value
        ? '/training/exercises/' + editing.value.id
        : '/training/exercises',
      editing.value ? 'PATCH' : 'POST',
      exercisePayload(form),
    )
    showForm.value = false
    editing.value = null
    await fetchList()
  })
}

async function setActive(exercise: Exercise, active: boolean) {
  const action = active ? 'reactivar' : 'archivar'
  if (!confirm('¿Quieres ' + action + ' «' + exercise.name + '»?')) return
  await run(async () => {
    await api.request('/training/exercises/' + exercise.id, 'PATCH', {
      is_active: active,
    })
    await fetchList()
  })
}

async function remove(exercise: Exercise) {
  if (!confirm('¿Eliminar definitivamente «' + exercise.name + '»?')) return
  await run(async () => {
    await api.request('/training/exercises/' + exercise.id, 'DELETE')
    await fetchList()
  })
}

function applyFilters() {
  page.value = 1
  load()
}

function clearFilters() {
  Object.assign(filters, {
    q: '',
    status: 'active',
    muscle_group: '',
    equipment: '',
  })
  applyFilters()
}

function changePage(value: number) {
  page.value = value
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">ENTRENAMIENTO · BIBLIOTECA</p>
        <h1>Mis ejercicios</h1>
        <p class="muted">
          Organiza tu biblioteca por grupo muscular y equipo.
        </p>
      </div>
      <UButton @click="openForm()">+ Nuevo ejercicio</UButton>
    </div>

    <ErrorNotice :error="error" />

    <form v-if="showForm" class="panel form-panel" @submit.prevent="save">
      <h2>{{ editing ? 'Editar ejercicio' : 'Nuevo ejercicio' }}</h2>
      <label>Nombre<input v-model="form.name" required maxlength="150" /></label>
      <fieldset class="visual-picker">
        <legend>Grupo muscular principal</legend>
        <div class="visual-options muscle-options">
          <label
            v-for="(label, key) in muscleGroups"
            :key="key"
            class="visual-option"
            :class="{ selected: form.primary_muscle_group === key }"
          >
            <input v-model="form.primary_muscle_group" type="radio" :value="key" required />
            <span class="visual-icon" aria-hidden="true">{{ muscleIcons[key] }}</span>
            <span>{{ label }}</span>
          </label>
        </div>
      </fieldset>
      <fieldset class="visual-picker">
        <legend>Equipo</legend>
        <div class="visual-options equipment-options">
          <label
            v-for="(label, key) in equipmentOptions"
            :key="key"
            class="visual-option"
            :class="{ selected: form.equipment === key }"
          >
            <input v-model="form.equipment" type="radio" :value="key" required />
            <span class="visual-icon equipment-icon" aria-hidden="true">{{ equipmentIcons[key] }}</span>
            <span>{{ label }}</span>
          </label>
        </div>
      </fieldset>
      <label
        >Instrucciones<textarea
          v-model="form.instructions"
          maxlength="5000"
          rows="4"
      /></label>
      <div class="row">
        <UButton type="submit" :loading="busy">
          {{ editing ? 'Confirmar cambios' : 'Guardar ejercicio' }}
        </UButton>
        <UButton
          color="gray"
          variant="ghost"
          :disabled="busy"
          @click="showForm = false"
          >Cancelar</UButton
        >
      </div>
    </form>

    <form class="filters" @submit.prevent="applyFilters">
      <label
        >Buscar<input v-model="filters.q" type="search" maxlength="100"
      /></label>
      <label
        >Estado<select v-model="filters.status">
          <option value="active">Activos</option>
          <option value="archived">Archivados</option>
          <option value="all">Todos</option>
        </select></label
      >
      <label
        >Músculo<select v-model="filters.muscle_group">
          <option value="">Todos</option>
          <option
            v-for="(label, key) in muscleGroups"
            :key="key"
            :value="key"
          >
            {{ label }}
          </option>
        </select></label
      >
      <label
        >Equipo<select v-model="filters.equipment">
          <option value="">Todos</option>
          <option
            v-for="(label, key) in equipmentOptions"
            :key="key"
            :value="key"
          >
            {{ label }}
          </option>
        </select></label
      >
      <UButton type="submit" color="gray">Filtrar</UButton>
      <UButton color="gray" variant="ghost" @click="clearFilters"
        >Limpiar</UButton
      >
    </form>

    <LoadingState v-if="busy" />
    <section v-else-if="list?.data.length" class="panel">
      <div class="section-heading">
        <h2>Biblioteca personal</h2>
        <span class="muted small">{{ list.meta.total }} ejercicios</span>
      </div>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Ejercicio</th>
              <th>Grupo principal</th>
              <th>Equipo</th>
              <th>Estado</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="exercise in list.data" :key="exercise.id">
              <td>
                <strong>{{ exercise.name }}</strong>
              </td>
              <td>{{ muscleGroups[exercise.primary_muscle_group] }}</td>
              <td>{{ equipmentOptions[exercise.equipment] }}</td>
              <td>
                <span class="badge">{{
                  exercise.is_active ? 'Activo' : 'Archivado'
                }}</span>
              </td>
              <td>
                <div class="row">
                  <button class="text-button" @click="openForm(exercise)">
                    Editar
                  </button>
                  <button
                    class="text-button"
                    @click="setActive(exercise, !exercise.is_active)"
                  >
                    {{ exercise.is_active ? 'Archivar' : 'Reactivar' }}
                  </button>
                  <button
                    class="text-button danger"
                    @click="remove(exercise)"
                  >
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
      title="Tu biblioteca está vacía"
      description="Crea tu primer ejercicio o revisa los filtros aplicados."
    >
      <UButton @click="openForm()">Crear ejercicio</UButton>
    </EmptyState>
  </div>
</template>

