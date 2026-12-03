<script setup lang="ts">
import type {
  Envelope,
  Food,
  MealTemplate,
  MealTemplateItem,
  Page,
} from '~/types/api'
import {
  formatNutrient,
  nutritionFields,
  type NutritionKey,
} from '~/services/foods'
import { mealNutrition } from '~/services/meals'

const api = useApi()
const { busy, error, run } = useTask()
const list = ref<Page<MealTemplate>>()
const foods = ref<Food[]>([])
const page = ref(1)
const search = ref('')
const selected = ref<MealTemplate | null>(null)
const showMealForm = ref(false)
const editingMeal = ref<MealTemplate | null>(null)
const mealForm = reactive({ name: '', notes: '' })
const showItemForm = ref(false)
const editingItem = ref<MealTemplateItem | null>(null)
const itemForm = reactive({ foodId: '', servingId: '', grams: '' })
const nutrientKeys = Object.keys(nutritionFields) as NutritionKey[]

const chosenFood = computed(() => foods.value.find(food => food.id === Number(itemForm.foodId)) ?? null)
const chosenServing = computed(() => chosenFood.value?.servings.find(serving => serving.id === Number(itemForm.servingId)) ?? null)
const preview = computed(() => {
  if (!selected.value || !showItemForm.value) return null
  const rows = selected.value.items
    .filter(item => item.id !== editingItem.value?.id)
    .map(item => ({ food: item.food, grams: item.grams }))
  const grams = Number(itemForm.grams)
  if (chosenFood.value && grams > 0) rows.push({ food: chosenFood.value, grams })
  return mealNutrition(rows)
})

function query() {
  const params = new URLSearchParams({ page: String(page.value) })
  if (search.value.trim()) params.set('q', search.value.trim())
  return params.toString()
}

async function fetchList(preferredId?: number) {
  list.value = await api.request<Page<MealTemplate>>('/nutrition/meals?' + query())
  const selectedId = preferredId ?? selected.value?.id
  selected.value = selectedId
    ? list.value.data.find(meal => meal.id === selectedId) ?? null
    : null
}

const load = () => run(async () => {
  const [, foodRows] = await Promise.all([
    fetchList(),
    api.all<Food>('/nutrition/foods'),
  ])
  foods.value = foodRows
})

function openMealForm(meal?: MealTemplate) {
  editingMeal.value = meal ?? null
  mealForm.name = meal?.name ?? ''
  mealForm.notes = meal?.notes ?? ''
  showMealForm.value = true
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function closeMealForm() {
  showMealForm.value = false
  editingMeal.value = null
}

async function saveMeal() {
  await run(async () => {
    const response = await api.request<Envelope<MealTemplate>>(
      editingMeal.value ? `/nutrition/meals/${editingMeal.value.id}` : '/nutrition/meals',
      editingMeal.value ? 'PATCH' : 'POST',
      { name: mealForm.name, notes: mealForm.notes || null },
    )
    closeMealForm()
    await fetchList(response.data.id)
    selected.value ??= response.data
  })
}

async function removeMeal(meal: MealTemplate) {
  if (!confirm(`¿Eliminar definitivamente «${meal.name}» y todos sus alimentos?`)) return
  await run(async () => {
    await api.request(`/nutrition/meals/${meal.id}`, 'DELETE')
    if (selected.value?.id === meal.id) selected.value = null
    await fetchList()
  })
}

function selectMeal(meal: MealTemplate) {
  selected.value = meal
  closeItemForm()
}

function openItemForm(item?: MealTemplateItem) {
  editingItem.value = item ?? null
  itemForm.foodId = item ? String(item.food.id) : ''
  itemForm.servingId = item?.serving ? String(item.serving.id) : ''
  itemForm.grams = item ? String(item.grams) : ''
  showItemForm.value = true
}

function closeItemForm() {
  showItemForm.value = false
  editingItem.value = null
  itemForm.foodId = ''
  itemForm.servingId = ''
  itemForm.grams = ''
}

function foodChanged() {
  itemForm.servingId = ''
  itemForm.grams = ''
}

function servingChanged() {
  if (chosenServing.value) itemForm.grams = String(chosenServing.value.grams)
}

function applyMeal(meal: MealTemplate) {
  selected.value = meal
  if (!list.value) return
  const index = list.value.data.findIndex(row => row.id === meal.id)
  if (index >= 0) list.value.data[index] = meal
}

async function saveItem() {
  if (!selected.value) return
  const mealId = selected.value.id
  await run(async () => {
    const response = await api.request<Envelope<MealTemplate>>(
      editingItem.value ? `/nutrition/meal-items/${editingItem.value.id}` : `/nutrition/meals/${mealId}/items`,
      editingItem.value ? 'PATCH' : 'POST',
      {
        food_id: Number(itemForm.foodId),
        food_serving_id: itemForm.servingId ? Number(itemForm.servingId) : null,
        grams: Number(itemForm.grams),
      },
    )
    applyMeal(response.data)
    closeItemForm()
  })
}

async function removeItem(item: MealTemplateItem) {
  if (!confirm(`¿Retirar «${item.food.name}» de esta comida?`)) return
  await run(async () => {
    const response = await api.request<Envelope<MealTemplate>>(`/nutrition/meal-items/${item.id}`, 'DELETE')
    applyMeal(response.data)
    if (editingItem.value?.id === item.id) closeItemForm()
  })
}

async function moveItem(index: number, direction: -1 | 1) {
  if (!selected.value) return
  const target = index + direction
  if (target < 0 || target >= selected.value.items.length) return
  const ids = selected.value.items.map(item => item.id)
  ;[ids[index], ids[target]] = [ids[target]!, ids[index]!]
  await run(async () => {
    const response = await api.request<Envelope<MealTemplate>>(
      `/nutrition/meals/${selected.value!.id}/items/reorder`,
      'PUT',
      { ids },
    )
    applyMeal(response.data)
  })
}

function applySearch() {
  page.value = 1
  selected.value = null
  closeItemForm()
  run(() => fetchList())
}

function changePage(value: number) {
  page.value = value
  selected.value = null
  closeItemForm()
  run(() => fetchList())
}

onMounted(load)
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">NUTRICIÓN · PLANTILLAS PERSONALES</p>
        <h1>Comidas reutilizables</h1>
        <p class="muted">Combina alimentos de tu biblioteca y reutiliza tus cantidades habituales.</p>
      </div>
      <UButton @click="openMealForm()">+ Nueva comida</UButton>
    </div>

    <ErrorNotice :error="error" />

    <form v-if="showMealForm" class="panel form-panel meal-form" @submit.prevent="saveMeal">
      <div class="section-heading">
        <div><h2>{{ editingMeal ? 'Editar comida' : 'Nueva comida' }}</h2><p class="muted">El nombre y las notas son privados.</p></div>
      </div>
      <div class="form-grid">
        <label>Nombre<input v-model="mealForm.name" required maxlength="150" placeholder="Ej. Desayuno habitual" /></label>
        <label>Notas <small>Opcional</small><textarea v-model="mealForm.notes" maxlength="5000" rows="3" /></label>
      </div>
      <div class="row">
        <UButton type="submit" :loading="busy">{{ editingMeal ? 'Confirmar cambios' : 'Crear comida' }}</UButton>
        <UButton type="button" color="gray" variant="ghost" :disabled="busy" @click="closeMealForm">Cancelar</UButton>
      </div>
    </form>

    <form class="filters" role="search" @submit.prevent="applySearch">
      <label>Buscar comidas<input v-model="search" type="search" maxlength="100" placeholder="Nombre o notas" /></label>
      <UButton type="submit" color="gray">Buscar</UButton>
      <UButton v-if="search" type="button" color="gray" variant="ghost" @click="search = ''; applySearch()">Limpiar</UButton>
    </form>

    <LoadingState v-if="busy && !list" />
    <section v-else-if="list?.data.length" class="meal-workspace">
      <div class="panel meal-library">
        <div class="section-heading"><h2>Mis comidas</h2><span class="muted small">{{ list.meta.total }} guardadas</span></div>
        <div class="meal-tabs" role="list">
          <article v-for="meal in list.data" :key="meal.id" :class="{ selected: selected?.id === meal.id }">
            <button type="button" class="meal-select" @click="selectMeal(meal)">
              <strong>{{ meal.name }}</strong>
              <span>{{ meal.items.length }} {{ meal.items.length === 1 ? 'alimento' : 'alimentos' }}</span>
              <small>{{ formatNutrient(meal.nutrition_totals.energy_kcal, 'energy_kcal') }} kcal</small>
            </button>
            <div class="row">
              <button type="button" class="text-button" @click="openMealForm(meal)">Editar</button>
              <button type="button" class="text-button danger" @click="removeMeal(meal)">Eliminar</button>
            </div>
          </article>
        </div>
        <PaginationControls :page="list.meta.current_page" :last="list.meta.last_page" :total="list.meta.total" @change="changePage" />
      </div>

      <section v-if="selected" class="panel meal-builder" aria-labelledby="meal-builder-title">
        <div class="section-heading meal-builder-heading">
          <div>
            <p class="eyebrow">CONSTRUCTOR</p>
            <h2 id="meal-builder-title">{{ selected.name }}</h2>
            <p v-if="selected.notes" class="muted notes">{{ selected.notes }}</p>
          </div>
          <UButton :disabled="foods.length === 0" @click="openItemForm()">+ Añadir alimento</UButton>
        </div>

        <dl class="nutrition-summary meal-totals" aria-label="Totales nutricionales de la comida">
          <div v-for="key in nutrientKeys" :key="key" :class="{ unknown: !selected.nutrition_completeness[key] }">
            <dt>{{ nutritionFields[key].label }}</dt>
            <dd>{{ formatNutrient(selected.nutrition_totals[key], key) }} {{ nutritionFields[key].unit }}</dd>
            <small>{{ selected.nutrition_completeness[key] ? 'total actual' : 'dato incompleto' }}</small>
          </div>
        </dl>
        <p v-if="selected.items.length && !selected.data_complete" class="incomplete-note">Los guiones indican que falta ese nutriente en al menos un alimento; no se ha contado como cero.</p>

        <div v-if="selected.items.length" class="meal-item-list">
          <article v-for="(item, index) in selected.items" :key="item.id">
            <span class="planned-position">{{ item.position }}</span>
            <div class="meal-item-main"><strong>{{ item.food.name }}</strong><small>{{ item.food.brand || 'Sin marca' }}<template v-if="item.serving"> · {{ item.serving.name }}</template></small></div>
            <div><small>Cantidad</small><strong>{{ formatNutrient(item.grams, 'protein_g') }} g</strong></div>
            <div><small>Energía</small><strong>{{ formatNutrient(item.nutrition.energy_kcal, 'energy_kcal') }} kcal</strong></div>
            <div class="row order-actions">
              <button type="button" :disabled="index === 0 || busy" :aria-label="`Subir ${item.food.name}`" @click="moveItem(index, -1)">↑</button>
              <button type="button" :disabled="index === selected.items.length - 1 || busy" :aria-label="`Bajar ${item.food.name}`" @click="moveItem(index, 1)">↓</button>
              <button type="button" class="text-button" @click="openItemForm(item)">Editar</button>
              <button type="button" class="text-button danger" @click="removeItem(item)">Retirar</button>
            </div>
          </article>
        </div>
        <div v-else class="meal-empty">
          <p>Esta comida todavía no contiene alimentos.</p>
          <p class="muted">Añade uno para calcular sus totales nutricionales.</p>
        </div>

        <form v-if="showItemForm" class="meal-item-form" @submit.prevent="saveItem">
          <div class="section-heading"><div><h2>{{ editingItem ? 'Editar alimento' : 'Añadir alimento' }}</h2><p class="muted">La ración propone gramos; puedes ajustar la cantidad exacta.</p></div></div>
          <div class="meal-item-fields">
            <label>Alimento<select v-model="itemForm.foodId" required @change="foodChanged">
              <option value="" disabled>Selecciona un alimento</option>
              <option v-for="food in foods" :key="food.id" :value="String(food.id)">{{ food.name }}{{ food.brand ? ` · ${food.brand}` : '' }}</option>
            </select></label>
            <label>Ración <small>Opcional</small><select v-model="itemForm.servingId" :disabled="!chosenFood || chosenFood.servings.length === 0" @change="servingChanged">
              <option value="">Cantidad personalizada</option>
              <option v-for="serving in chosenFood?.servings ?? []" :key="serving.id" :value="String(serving.id)">{{ serving.name }} · {{ serving.grams }} g</option>
            </select></label>
            <label>Gramos<input v-model="itemForm.grams" required type="number" min="0.001" max="100000" step="0.001" inputmode="decimal" /></label>
          </div>

          <div v-if="preview" class="preview-totals" aria-live="polite">
            <strong>Totales antes de guardar</strong>
            <span v-for="key in nutrientKeys" :key="key">{{ nutritionFields[key].label }}: {{ formatNutrient(preview.values[key], key) }} {{ nutritionFields[key].unit }}</span>
          </div>
          <div class="row">
            <UButton type="submit" :loading="busy">{{ editingItem ? 'Guardar cambios' : 'Añadir a la comida' }}</UButton>
            <UButton type="button" color="gray" variant="ghost" :disabled="busy" @click="closeItemForm">Cancelar</UButton>
          </div>
        </form>
      </section>
      <div v-else class="panel meal-placeholder"><p>Selecciona una comida para editar sus alimentos y cantidades.</p></div>
    </section>

    <EmptyState v-else-if="!error" title="No hay comidas reutilizables" description="Crea una plantilla para guardar una combinación habitual de alimentos.">
      <UButton @click="openMealForm()">Crear primera comida</UButton>
    </EmptyState>

    <div v-if="foods.length === 0 && list" class="panel food-required">
      <div><h2>Primero necesitas alimentos</h2><p class="muted">Las comidas solo pueden usar alimentos de tu biblioteca personal.</p></div>
      <NuxtLink class="button-link" to="/nutrition/foods">Ir a Mis alimentos</NuxtLink>
    </div>
  </div>
</template>
