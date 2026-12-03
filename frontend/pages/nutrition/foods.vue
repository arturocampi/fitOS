<script setup lang="ts">
import type { Envelope, Food, FoodServing, Page } from '~/types/api'
import {
  foodDraft,
  foodPayload,
  formatNutrient,
  nutritionFields,
  type FoodDraft,
  type NutritionKey,
} from '~/services/foods'

const api = useApi()
const { busy, error, run } = useTask()
const list = ref<Page<Food>>()
const page = ref(1)
const selected = ref<Food | null>(null)
const showForm = ref(false)
const editing = ref<Food | null>(null)
const form = reactive<FoodDraft>(foodDraft())
const servingForm = reactive({ name: '', grams: '' })
const editingServing = ref<FoodServing | null>(null)
const filters = reactive({ q: '', data_status: 'all' })
const nutrientKeys = Object.keys(nutritionFields) as NutritionKey[]

function query() {
  const params = new URLSearchParams({ page: String(page.value) })
  if (filters.q) params.set('q', filters.q)
  if (filters.data_status !== 'all') params.set('data_status', filters.data_status)
  return params.toString()
}

async function fetchList(preferredId?: number) {
  list.value = await api.request<Page<Food>>('/nutrition/foods?' + query())
  const selectedId = preferredId ?? selected.value?.id
  selected.value = selectedId
    ? list.value.data.find(food => food.id === selectedId) ?? null
    : selected.value
}

const load = () => run(() => fetchList())

function openForm(food?: Food) {
  editing.value = food ?? null
  Object.assign(form, foodDraft(food))
  showForm.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function saveFood() {
  await run(async () => {
    const response = await api.request<Envelope<Food>>(
      editing.value ? `/nutrition/foods/${editing.value.id}` : '/nutrition/foods',
      editing.value ? 'PATCH' : 'POST',
      foodPayload(form),
    )
    showForm.value = false
    editing.value = null
    await fetchList(response.data.id)
    if (!selected.value) selected.value = response.data
  })
}

async function removeFood(food: Food) {
  const suffix = food.servings.length ? ' También se eliminarán sus raciones.' : ''
  if (!confirm(`¿Eliminar definitivamente «${food.name}»?${suffix}`)) return
  await run(async () => {
    await api.request(`/nutrition/foods/${food.id}`, 'DELETE')
    if (selected.value?.id === food.id) selected.value = null
    await fetchList()
  })
}

function selectFood(food: Food) {
  selected.value = food
  resetServingForm()
}

function editServing(serving: FoodServing) {
  editingServing.value = serving
  servingForm.name = serving.name
  servingForm.grams = String(serving.grams)
}

function resetServingForm() {
  editingServing.value = null
  servingForm.name = ''
  servingForm.grams = ''
}

async function saveServing() {
  if (!selected.value) return
  const foodId = selected.value.id
  await run(async () => {
    await api.request(
      editingServing.value
        ? `/nutrition/food-servings/${editingServing.value.id}`
        : `/nutrition/foods/${foodId}/servings`,
      editingServing.value ? 'PATCH' : 'POST',
      { name: servingForm.name, grams: Number(servingForm.grams) },
    )
    resetServingForm()
    await fetchList(foodId)
  })
}

async function removeServing(serving: FoodServing) {
  if (!selected.value || !confirm(`¿Eliminar la ración «${serving.name}»?`)) return
  const foodId = selected.value.id
  await run(async () => {
    await api.request(`/nutrition/food-servings/${serving.id}`, 'DELETE')
    await fetchList(foodId)
  })
}

function applyFilters() {
  page.value = 1
  selected.value = null
  load()
}

function clearFilters() {
  filters.q = ''
  filters.data_status = 'all'
  applyFilters()
}

function changePage(value: number) {
  page.value = value
  selected.value = null
  load()
}

onMounted(load)
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">NUTRICIÓN · BIBLIOTECA PERSONAL</p>
        <h1>Mis alimentos</h1>
        <p class="muted">Registra valores por 100 g y crea tus raciones habituales.</p>
      </div>
      <UButton @click="openForm()">+ Nuevo alimento</UButton>
    </div>

    <ErrorNotice :error="error" />

    <form v-if="showForm" class="panel form-panel food-form" @submit.prevent="saveFood">
      <div class="section-heading">
        <div>
          <h2>{{ editing ? 'Editar alimento' : 'Nuevo alimento' }}</h2>
          <p class="muted">Deja vacío cualquier dato que no conozcas. Cero sí se conserva como valor explícito.</p>
        </div>
      </div>
      <div class="form-grid">
        <label>Nombre<input v-model="form.name" required maxlength="150" /></label>
        <label>Marca <small>Opcional</small><input v-model="form.brand" maxlength="150" /></label>
      </div>
      <fieldset class="nutrition-fieldset">
        <legend>Valores por 100 g</legend>
        <div class="nutrition-input-grid">
          <label v-for="key in nutrientKeys" :key="key">
            {{ nutritionFields[key].label }} ({{ nutritionFields[key].unit }})
            <input
              v-model="form[key]"
              type="number"
              min="0"
              :max="nutritionFields[key].max"
              :step="nutritionFields[key].step"
              inputmode="decimal"
            />
          </label>
        </div>
      </fieldset>
      <div class="row">
        <UButton type="submit" :loading="busy">{{ editing ? 'Confirmar cambios' : 'Guardar alimento' }}</UButton>
        <UButton color="gray" variant="ghost" :disabled="busy" @click="showForm = false">Cancelar</UButton>
      </div>
    </form>

    <form class="filters" @submit.prevent="applyFilters">
      <label>Buscar por nombre o marca<input v-model="filters.q" type="search" maxlength="100" /></label>
      <label>Datos nutricionales<select v-model="filters.data_status">
        <option value="all">Todos</option>
        <option value="complete">Completos</option>
        <option value="incomplete">Con datos pendientes</option>
      </select></label>
      <UButton type="submit" color="gray">Filtrar</UButton>
      <UButton color="gray" variant="ghost" @click="clearFilters">Limpiar</UButton>
    </form>

    <LoadingState v-if="busy && !list" />
    <section v-else-if="list?.data.length" class="panel food-library">
      <div class="section-heading">
        <h2>Biblioteca personal</h2>
        <span class="muted small">{{ list.meta.total }} alimentos</span>
      </div>
      <div class="table-scroll">
        <table>
          <thead><tr><th>Alimento</th><th>Energía</th><th>Proteína</th><th>Carbohidratos</th><th>Grasa</th><th>Fibra</th><th>Ficha</th><th>Acciones</th></tr></thead>
          <tbody>
            <tr v-for="food in list.data" :key="food.id" :class="{ 'selected-row': selected?.id === food.id }">
              <td><strong>{{ food.name }}</strong><small class="food-brand">{{ food.brand || 'Sin marca' }}</small></td>
              <td>{{ formatNutrient(food.nutrition_per_100g.energy_kcal, 'energy_kcal') }} kcal</td>
              <td>{{ formatNutrient(food.nutrition_per_100g.protein_g, 'protein_g') }} g</td>
              <td>{{ formatNutrient(food.nutrition_per_100g.carbohydrates_g, 'carbohydrates_g') }} g</td>
              <td>{{ formatNutrient(food.nutrition_per_100g.fat_g, 'fat_g') }} g</td>
              <td>{{ formatNutrient(food.nutrition_per_100g.fiber_g, 'fiber_g') }} g</td>
              <td><span class="badge" :class="{ incomplete: !food.data_complete }">{{ food.data_complete ? 'Completa' : 'Incompleta' }}</span></td>
              <td><div class="row food-actions">
                <button class="text-button" @click="selectFood(food)">Ver raciones</button>
                <button class="text-button" @click="openForm(food)">Editar</button>
                <button class="text-button danger" @click="removeFood(food)">Eliminar</button>
              </div></td>
            </tr>
          </tbody>
        </table>
      </div>
      <PaginationControls :page="list.meta.current_page" :last="list.meta.last_page" :total="list.meta.total" @change="changePage" />
    </section>
    <EmptyState v-else-if="!error" title="Tu biblioteca de alimentos está vacía" description="Crea tu primer alimento o revisa los filtros aplicados.">
      <UButton @click="openForm()">Crear alimento</UButton>
    </EmptyState>

    <section v-if="selected" class="panel food-detail" aria-labelledby="food-detail-title">
      <div class="section-heading">
        <div><p class="eyebrow">DETALLE Y RACIONES</p><h2 id="food-detail-title">{{ selected.name }}</h2><p class="muted">{{ selected.brand || 'Sin marca' }}</p></div>
        <button class="text-button" @click="selected = null">Cerrar detalle</button>
      </div>

      <dl class="nutrition-summary">
        <div v-for="key in nutrientKeys" :key="key">
          <dt>{{ nutritionFields[key].label }}</dt>
          <dd>{{ formatNutrient(selected.nutrition_per_100g[key], key) }} {{ nutritionFields[key].unit }}</dd>
          <small>por 100 g</small>
        </div>
      </dl>

      <div class="energy-method">
        <strong>Energía declarada y estimada</strong>
        <p v-if="selected.energy_comparison.estimated_from_macros_kcal != null">
          Estimación por macros: {{ formatNutrient(selected.energy_comparison.estimated_from_macros_kcal, 'energy_kcal') }} kcal.
          <span v-if="selected.energy_comparison.difference_kcal != null">Diferencia declarada: {{ formatNutrient(selected.energy_comparison.difference_kcal, 'energy_kcal') }} kcal.</span>
        </p>
        <p v-else class="muted">No se estima porque falta al menos un macronutriente o la fibra.</p>
        <small class="muted">Fórmula: {{ selected.energy_comparison.formula }}. Es una estimación informativa; nunca reemplaza la energía declarada.</small>
      </div>

      <div class="servings-layout">
        <div>
          <div class="section-heading"><h2>Raciones</h2><span class="muted small">{{ selected.servings.length }} guardadas</span></div>
          <div v-if="selected.servings.length" class="serving-list">
            <article v-for="serving in selected.servings" :key="serving.id">
              <div><strong>{{ serving.name }}</strong><span>{{ formatNutrient(serving.grams, 'protein_g') }} g</span></div>
              <div class="serving-values">
                <span v-for="key in nutrientKeys" :key="key"><small>{{ nutritionFields[key].label }}</small>{{ formatNutrient(serving.nutrition[key], key) }} {{ nutritionFields[key].unit }}</span>
              </div>
              <div class="row"><button class="text-button" @click="editServing(serving)">Editar</button><button class="text-button danger" @click="removeServing(serving)">Eliminar</button></div>
            </article>
          </div>
          <p v-else class="muted">Todavía no has definido raciones para este alimento.</p>
        </div>
        <form class="serving-form" @submit.prevent="saveServing">
          <h2>{{ editingServing ? 'Editar ración' : 'Nueva ración' }}</h2>
          <label>Nombre de la ración<input v-model="servingForm.name" required maxlength="100" placeholder="Ej. vaso, unidad o cucharada" /></label>
          <label>Gramos<input v-model="servingForm.grams" required type="number" min="0.001" max="100000" step="0.001" inputmode="decimal" /></label>
          <div class="row"><UButton type="submit" :loading="busy">{{ editingServing ? 'Guardar cambios' : 'Añadir ración' }}</UButton><UButton v-if="editingServing" color="gray" variant="ghost" @click="resetServingForm">Cancelar</UButton></div>
        </form>
      </div>
    </section>
  </div>
</template>
