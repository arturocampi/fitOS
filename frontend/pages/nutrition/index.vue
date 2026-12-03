<script setup lang="ts">
import type {
  Envelope,
  Food,
  FoodIntake,
  FoodIntakeItem,
  MealTemplate,
  NutritionDaily,
  NutritionTarget,
  NutritionMealSummary,
} from '~/types/api'
import { formatNutrient, nutritionFields, type NutritionKey } from '~/services/foods'
import { localDateTime, toUtc } from '~/services/measurements'
import {
  mealTypeLabels,
  nutritionKeys,
  targetDraft,
  targetPayload,
  type TargetDraft,
} from '~/services/nutritionDiary'

const api = useApi()
const { calendarDate } = useDates()
const { timezone } = useAuth()
const { busy, error, run } = useTask()
const daily = ref<NutritionDaily>()
const foods = ref<Food[]>([])
const meals = ref<MealTemplate[]>([])
const targets = ref<NutritionTarget[]>([])
const selectedDate = ref('')
const showEnergyGraph = ref(false)
const showIntakeForm = ref(false)
const intakeRequestId = ref(crypto.randomUUID())
const intakeForm = reactive({
  sourceType: 'food' as 'food' | 'meal',
  foodId: '',
  servingId: '',
  mealId: '',
  grams: '',
  consumedAt: '',
  mealType: 'breakfast' as FoodIntake['meal_type'],
  name: '',
  notes: '',
})
const editingIntake = ref<FoodIntake | null>(null)
const editForm = reactive({ consumedAt: '', mealType: 'other' as FoodIntake['meal_type'], name: '', notes: '' })
const editingItem = ref<FoodIntakeItem | null>(null)
const itemGrams = ref('')
const showTargets = ref(false)
const showTargetForm = ref(false)
const editingTarget = ref<NutritionTarget | null>(null)
const targetForm = reactive<TargetDraft>(targetDraft())
const hasDailyRecords = computed(() => !!daily.value && (daily.value.intakes.length > 0 || daily.value.imported_meals.length > 0))

const selectedFood = computed(() => foods.value.find(food => food.id === Number(intakeForm.foodId)) ?? null)
const selectedServing = computed(() => selectedFood.value?.servings.find(serving => serving.id === Number(intakeForm.servingId)) ?? null)
const hasSources = computed(() => foods.value.length > 0 || meals.value.some(meal => meal.items.length > 0))

function today() {
  return localDateTime(new Date().toISOString(), timezone.value).slice(0, 10)
}

async function fetchDaily() {
  const requestedDate = selectedDate.value
  const response = await api.request<Envelope<NutritionDaily>>(`/nutrition/daily?date=${requestedDate}`)
  if (selectedDate.value === requestedDate) daily.value = response.data
}

async function fetchTargets() {
  targets.value = await api.all<NutritionTarget>('/nutrition/targets')
}

async function load() {
  const [, foodRows, mealRows] = await Promise.all([
    fetchDaily(),
    api.all<Food>('/nutrition/foods'),
    api.all<MealTemplate>('/nutrition/meals'),
    fetchTargets(),
  ])
  foods.value = foodRows
  meals.value = mealRows
}

function changeDay(offset: number) {
  const date = new Date(`${selectedDate.value}T12:00:00Z`)
  date.setUTCDate(date.getUTCDate() + offset)
  selectedDate.value = date.toISOString().slice(0, 10)
  closeEditors()
  run(fetchDaily)
}

function chooseDate() {
  closeEditors()
  run(fetchDaily)
}

function openIntake() {
  intakeRequestId.value = crypto.randomUUID()
  intakeForm.sourceType = foods.value.length ? 'food' : 'meal'
  intakeForm.foodId = String(foods.value[0]?.id ?? '')
  intakeForm.servingId = ''
  intakeForm.mealId = String(meals.value.find(meal => meal.items.length)?.id ?? '')
  intakeForm.grams = ''
  intakeForm.consumedAt = `${selectedDate.value}T${localDateTime(new Date().toISOString(), timezone.value).slice(11)}`
  intakeForm.mealType = 'breakfast'
  intakeForm.name = ''
  intakeForm.notes = ''
  showIntakeForm.value = true
}

function sourceChanged() {
  intakeForm.servingId = ''
  intakeForm.grams = ''
}

function foodChanged() {
  intakeForm.servingId = ''
  intakeForm.grams = ''
}

function servingChanged() {
  if (selectedServing.value) intakeForm.grams = String(selectedServing.value.grams)
}

async function saveIntake() {
  await run(async () => {
    await api.request('/nutrition/intakes', 'POST', {
      client_request_id: intakeRequestId.value,
      source_type: intakeForm.sourceType,
      food_id: intakeForm.sourceType === 'food' ? Number(intakeForm.foodId) : undefined,
      food_serving_id: intakeForm.sourceType === 'food' && intakeForm.servingId ? Number(intakeForm.servingId) : null,
      grams: intakeForm.sourceType === 'food' ? Number(intakeForm.grams) : undefined,
      meal_template_id: intakeForm.sourceType === 'meal' ? Number(intakeForm.mealId) : undefined,
      consumed_at: toUtc(intakeForm.consumedAt, timezone.value),
      meal_type: intakeForm.mealType,
      name: intakeForm.name || null,
      notes: intakeForm.notes || null,
    })
    showIntakeForm.value = false
    await fetchDaily()
  })
}

function openEditIntake(intake: FoodIntake) {
  editingIntake.value = intake
  editForm.consumedAt = localDateTime(intake.consumed_at, timezone.value)
  editForm.mealType = intake.meal_type
  editForm.name = intake.name ?? ''
  editForm.notes = intake.notes ?? ''
}

async function saveIntakeEdit() {
  if (!editingIntake.value || !confirm('¿Guardar estos cambios en la ingesta? La plantilla original no se modificará.')) return
  await run(async () => {
    await api.request(`/nutrition/intakes/${editingIntake.value!.id}`, 'PATCH', {
      consumed_at: toUtc(editForm.consumedAt, timezone.value),
      meal_type: editForm.mealType,
      name: editForm.name || null,
      notes: editForm.notes || null,
    })
    editingIntake.value = null
    await fetchDaily()
  })
}

async function removeIntake(intake: FoodIntake) {
  if (!confirm(`¿Eliminar definitivamente esta ingesta de ${mealTypeLabels[intake.meal_type].toLowerCase()}?`)) return
  await run(async () => {
    await api.request(`/nutrition/intakes/${intake.id}`, 'DELETE')
    closeEditors()
    await fetchDaily()
  })
}

async function removeImportedMeal(meal: NutritionMealSummary) {
  if (!confirm(`¿Eliminar el resumen importado de ${meal.meal_name}? Podrás volver a importarlo desde su CSV.`)) return
  await run(async () => {
    await api.request(`/nutrition/imported-meals/${meal.id}`, 'DELETE')
    await fetchDaily()
  })
}

function openItemEdit(item: FoodIntakeItem) {
  editingItem.value = item
  itemGrams.value = String(item.grams)
}

async function saveItemEdit() {
  if (!editingItem.value || !confirm('¿Guardar la nueva cantidad? Se conservarán los valores nutricionales del snapshot original.')) return
  await run(async () => {
    await api.request(`/nutrition/intake-items/${editingItem.value!.id}`, 'PATCH', { grams: Number(itemGrams.value) })
    editingItem.value = null
    await fetchDaily()
  })
}

function openTarget(target?: NutritionTarget) {
  editingTarget.value = target ?? null
  Object.assign(targetForm, targetDraft(target))
  if (!target) targetForm.starts_on = selectedDate.value
  showTargetForm.value = true
  showTargets.value = true
}

async function saveTarget() {
  await run(async () => {
    await api.request(
      editingTarget.value ? `/nutrition/targets/${editingTarget.value.id}` : '/nutrition/targets',
      editingTarget.value ? 'PATCH' : 'POST',
      targetPayload(targetForm),
    )
    showTargetForm.value = false
    editingTarget.value = null
    await Promise.all([fetchTargets(), fetchDaily()])
  })
}

async function removeTarget(target: NutritionTarget) {
  if (!confirm('¿Eliminar este período de objetivos nutricionales? No se modificarán las ingestas.')) return
  await run(async () => {
    await api.request(`/nutrition/targets/${target.id}`, 'DELETE')
    await Promise.all([fetchTargets(), fetchDaily()])
  })
}

function closeEditors() {
  showIntakeForm.value = false
  editingIntake.value = null
  editingItem.value = null
}

function intakeTitle(intake: FoodIntake) {
  return intake.name || mealTypeLabels[intake.meal_type]
}

function time(iso: string) {
  return new Intl.DateTimeFormat('es-ES', { timeZone: timezone.value, hour: '2-digit', minute: '2-digit' }).format(new Date(iso))
}

function displayDifference(key: NutritionKey) {
  const value = daily.value?.comparison[key].difference
  if (value == null) return '—'
  return `${value > 0 ? '+' : ''}${formatNutrient(value, key)} ${nutritionFields[key].unit}`
}

function progress(key: NutritionKey) {
  return Math.min(100, Math.max(0, daily.value?.comparison[key].percent ?? 0))
}

onMounted(() => {
  selectedDate.value = today()
  run(load)
})
</script>

<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">NUTRICIÓN · REGISTRO DIARIO</p>
        <h1>Diario nutricional</h1>
        <p class="muted">Registra lo consumido con snapshots históricos y compáralo de forma neutral.</p>
      </div>
      <div class="row">
        <UButton color="gray" variant="soft" @click="showTargets = !showTargets">Objetivos</UButton>
        <UButton :disabled="!hasSources" @click="openIntake">+ Registrar ingesta</UButton>
      </div>
    </div>

    <ErrorNotice :error="error" />

    <section class="panel diary-date-bar" aria-label="Día del diario">
      <div class="diary-day-buttons" role="group" aria-label="Cambiar día"><button type="button" aria-label="Día anterior" @click="changeDay(-1)">←</button><button type="button" aria-label="Día siguiente" @click="changeDay(1)">→</button></div>
      <DateInput v-model="selectedDate" aria-label="Fecha" required @change="chooseDate" />
      <UButton color="gray" class="diary-graph-button" :disabled="busy || !daily" @click="showEnergyGraph = true">Gráfico</UButton>
      <button v-if="selectedDate !== today()" type="button" class="text-button" @click="selectedDate = today(); chooseDate()">Volver a hoy</button>
    </section>
    <NutritionEnergyDialog v-if="showEnergyGraph && daily" :daily="daily" @close="showEnergyGraph = false" />

    <section v-if="showTargets" class="panel target-manager">
      <div class="section-heading">
        <div><h2>Objetivos nutricionales</h2><p class="muted">Valores opcionales por período. No generan recomendaciones ni cambian tus registros.</p></div>
        <UButton v-if="!showTargetForm" color="gray" @click="openTarget()">+ Nuevo período</UButton>
      </div>
      <form v-if="showTargetForm" class="target-form" @submit.prevent="saveTarget">
        <div class="form-grid">
          <DateInput v-model="targetForm.starts_on" label="Desde" required />
          <DateInput v-model="targetForm.ends_on" label="Hasta (Opcional, inclusive)" :min="targetForm.starts_on" />
        </div>
        <div class="nutrition-input-grid">
          <label v-for="key in nutritionKeys" :key="key">{{ nutritionFields[key].label }} ({{ nutritionFields[key].unit }})<input v-model="targetForm[key]" type="number" min="0" :max="key === 'energy_kcal' ? 50000 : 5000" :step="nutritionFields[key].step" /></label>
        </div>
        <div class="row">
          <UButton type="submit" :loading="busy">{{ editingTarget ? 'Guardar cambios' : 'Crear objetivo' }}</UButton>
          <UButton type="button" color="gray" variant="ghost" @click="showTargetForm = false; editingTarget = null">Cancelar</UButton>
        </div>
      </form>
      <div v-if="targets.length" class="target-list">
        <article v-for="target in targets" :key="target.id">
          <div><strong>{{ calendarDate(target.starts_on) }} → {{ target.ends_on ? calendarDate(target.ends_on) : 'sin fecha final' }}</strong><small>{{ nutritionKeys.filter(key => target.targets[key] != null).map(key => `${nutritionFields[key].label}: ${formatNutrient(target.targets[key], key)} ${nutritionFields[key].unit}`).join(' · ') }}</small></div>
          <div class="row"><button type="button" class="text-button" @click="openTarget(target)">Editar</button><button type="button" class="text-button danger" @click="removeTarget(target)">Eliminar</button></div>
        </article>
      </div>
      <p v-else-if="!showTargetForm" class="muted">No has definido objetivos nutricionales.</p>
    </section>

    <form v-if="showIntakeForm" class="panel form-panel intake-form" @submit.prevent="saveIntake">
      <div class="section-heading"><div><h2>Registrar ingesta</h2><p class="muted">Se copiarán los valores actuales; los cambios futuros en la biblioteca no alterarán este registro.</p></div></div>
      <fieldset class="source-picker">
        <legend>Origen</legend>
        <label><input v-model="intakeForm.sourceType" type="radio" value="food" :disabled="foods.length === 0" @change="sourceChanged" /> Alimento</label>
        <label><input v-model="intakeForm.sourceType" type="radio" value="meal" :disabled="!meals.some(meal => meal.items.length)" @change="sourceChanged" /> Comida reutilizable</label>
      </fieldset>
      <div class="form-grid">
        <label v-if="intakeForm.sourceType === 'food'">Alimento<select v-model="intakeForm.foodId" required aria-label="Seleccionar alimento" @change="foodChanged"><option v-for="food in foods" :key="food.id" :value="String(food.id)">{{ food.name }}{{ food.brand ? ` · ${food.brand}` : '' }}</option></select></label>
        <label v-else>Comida<select v-model="intakeForm.mealId" required aria-label="Seleccionar comida reutilizable"><option v-for="meal in meals.filter(row => row.items.length)" :key="meal.id" :value="String(meal.id)">{{ meal.name }} · {{ meal.items.length }} alimentos</option></select></label>
        <label v-if="intakeForm.sourceType === 'food'">Ración <small>Opcional</small><select v-model="intakeForm.servingId" :disabled="!selectedFood?.servings.length" @change="servingChanged"><option value="">Cantidad personalizada</option><option v-for="serving in selectedFood?.servings ?? []" :key="serving.id" :value="String(serving.id)">{{ serving.name }} · {{ serving.grams }} g</option></select></label>
        <label v-if="intakeForm.sourceType === 'food'">Gramos<input v-model="intakeForm.grams" required type="number" min="0.001" max="100000" step="0.001" /></label>
        <DateInput v-model="intakeForm.consumedAt" label="Fecha y hora" required with-time />
        <label>Tipo<select v-model="intakeForm.mealType"><option v-for="(label, value) in mealTypeLabels" :key="value" :value="value">{{ label }}</option></select></label>
        <label>Nombre visible <small>Opcional</small><input v-model="intakeForm.name" maxlength="150" /></label>
        <label>Notas <small>Opcional</small><textarea v-model="intakeForm.notes" maxlength="5000" rows="3" /></label>
      </div>
      <div class="row"><UButton type="submit" :loading="busy">Guardar snapshot</UButton><UButton type="button" color="gray" variant="ghost" @click="showIntakeForm = false">Cancelar</UButton></div>
    </form>

    <LoadingState v-if="busy && !daily" />
    <template v-else-if="daily">
      <section class="daily-summary">
        <article v-for="key in nutritionKeys" :key="key" class="metric-card" :class="{ 'unknown-total': !daily.nutrition_completeness[key] && hasDailyRecords }">
          <p>{{ nutritionFields[key].label.toUpperCase() }}</p>
          <strong class="metric-value">{{ formatNutrient(daily.nutrition_totals[key], key) }} <small>{{ nutritionFields[key].unit }}</small></strong>
          <template v-if="daily.comparison[key].target != null">
            <progress :value="progress(key)" max="100" :aria-label="`Proporción de ${nutritionFields[key].label}`" />
            <small>Objetivo {{ formatNutrient(daily.comparison[key].target, key) }} · diferencia {{ displayDifference(key) }}</small>
          </template>
          <small v-else>{{ hasDailyRecords ? (daily.nutrition_completeness[key] ? 'Total registrado' : 'Dato incompleto') : 'Sin registros' }}</small>
        </article>
      </section>
      <p v-if="hasDailyRecords && !daily.data_complete" class="incomplete-note">Algún registro no tenía todos sus nutrientes. Los totales afectados aparecen como “—”; no se han sustituido por cero.</p>
      <p v-if="!daily.target" class="small muted neutral-note">No hay objetivo aplicable a este día. Puedes registrar ingestas igualmente.</p>

      <section v-if="daily.intakes.length" class="intake-list">
        <article v-for="intake in daily.intakes" :key="intake.id" class="panel intake-card">
          <div class="intake-heading">
            <div><p class="eyebrow">{{ mealTypeLabels[intake.meal_type].toUpperCase() }} · {{ time(intake.consumed_at) }}</p><h2>{{ intakeTitle(intake) }}</h2><p v-if="intake.notes" class="muted notes">{{ intake.notes }}</p></div>
            <div class="row"><button type="button" class="text-button" @click="openEditIntake(intake)">Editar</button><button type="button" class="text-button danger" @click="removeIntake(intake)">Eliminar</button></div>
          </div>
          <div class="snapshot-label">Snapshot histórico · {{ intake.meal_template_id ? 'creado desde comida reutilizable' : 'valores copiados al registrar' }}</div>
          <div class="intake-items">
            <div v-for="item in intake.items" :key="item.id">
              <span><strong>{{ item.name }}</strong><small>{{ item.brand || 'Sin marca' }} · {{ formatNutrient(item.grams, 'protein_g') }} g</small></span>
              <span>{{ formatNutrient(item.nutrition.energy_kcal, 'energy_kcal') }} kcal</span>
              <button type="button" class="text-button" @click="openItemEdit(item)">Editar cantidad</button>
            </div>
          </div>
        </article>
      </section>
      <section v-if="daily.imported_meals.length" class="intake-list" aria-label="Comidas importadas de MyFitnessPal">
        <article v-for="meal in daily.imported_meals" :key="meal.id" class="panel intake-card">
          <div class="intake-heading"><div><p class="eyebrow">MYFITNESSPAL · CSV · {{ calendarDate(meal.consumed_on) }}</p><h2>{{ meal.meal_name }}</h2></div><button type="button" class="text-button danger" @click="removeImportedMeal(meal)">Eliminar resumen</button></div>
          <p class="snapshot-label">Resumen por comida · sin detalle de alimentos, gramos ni hora</p>
          <div class="nutrition-input-grid"><div v-for="key in nutritionKeys" :key="key"><small class="muted">{{ nutritionFields[key].label }}</small><p>{{ formatNutrient(meal.nutrition[key], key) }} {{ nutritionFields[key].unit }}</p></div></div>
          <p v-if="meal.notes" class="notes muted">{{ meal.notes }}</p>
        </article>
      </section>
      <p v-if="daily.imported_meals.length && daily.intakes.length" class="small muted">El total suma tus ingestas y los resúmenes importados. Comprueba que no hayas registrado una misma comida en ambas fuentes.</p>
      <EmptyState v-if="!hasDailyRecords" title="Sin ingestas este día" description="Registra un alimento o una comida reutilizable para crear un snapshot histórico.">
        <UButton v-if="hasSources" @click="openIntake">Registrar ingesta</UButton>
      </EmptyState>
    </template>

    <form v-if="editingIntake" class="panel form-panel edit-intake-form" @submit.prevent="saveIntakeEdit">
      <div class="section-heading"><h2>Editar ingesta</h2><button type="button" class="text-button" @click="editingIntake = null">Cerrar</button></div>
      <div class="form-grid">
        <DateInput v-model="editForm.consumedAt" label="Fecha y hora" required with-time />
        <label>Tipo<select v-model="editForm.mealType"><option v-for="(label, value) in mealTypeLabels" :key="value" :value="value">{{ label }}</option></select></label>
        <label>Nombre<input v-model="editForm.name" maxlength="150" /></label>
        <label>Notas<textarea v-model="editForm.notes" maxlength="5000" rows="3" /></label>
      </div>
      <UButton type="submit" :loading="busy">Confirmar cambios</UButton>
    </form>

    <form v-if="editingItem" class="panel item-edit-form" @submit.prevent="saveItemEdit">
      <div><h2>Editar cantidad de {{ editingItem.name }}</h2><p class="muted">Los nutrientes por 100 g permanecen en el snapshot original.</p></div>
      <label>Gramos<input v-model="itemGrams" required type="number" min="0.001" max="100000" step="0.001" /></label>
      <div class="row"><UButton type="submit" :loading="busy">Confirmar cantidad</UButton><UButton type="button" color="gray" variant="ghost" @click="editingItem = null">Cancelar</UButton></div>
    </form>

    <div v-if="!hasSources && daily" class="panel food-required">
      <div><h2>Necesitas alimentos o comidas</h2><p class="muted">Crea primero una entrada en tu biblioteca nutricional.</p></div>
      <NuxtLink class="button-link" to="/nutrition/foods">Ir a Mis alimentos</NuxtLink>
    </div>
  </div>
</template>
