<script setup lang="ts">
import type { Envelope, MyFitnessPalImportReport } from '~/types/api'
import { formatNumber } from '~/services/measurements'
import { nutritionFields, formatNutrient } from '~/services/foods'

const api = useApi()
const { unitSystem, user } = useAuth()
const { calendarDate } = useDates()
function mealName(name: string | undefined) {
  const alias = name && user.value?.profile.imported_meal_names?.[name]
  return typeof alias === 'string' && alias ? alias : name ?? ''
}
const { busy, error, run } = useTask()
const files = shallowRef<File[]>([])
const unit = computed(() => unitSystem.value === 'imperial' ? 'lb' : 'kg')
const preview = ref<MyFitnessPalImportReport | null>(null)
const result = ref<MyFitnessPalImportReport | null>(null)
const accepted = ref(false)
const previewPage = ref(1)
const visibleRows = computed(() => preview.value?.rows.slice((previewPage.value - 1) * 50, previewPage.value * 50) ?? [])
const fileLabels = { weight: 'Medidas', nutrition: 'Nutrición', exercise: 'Ejercicios (omitido)' }
const statusLabels = { new: 'Nuevo', duplicate: 'Duplicado: se omite', conflict: 'Conflicto: se omite' }

function resetPreview() {
  preview.value = null
  result.value = null
  accepted.value = false
  previewPage.value = 1
  error.value = null
}
function selectFiles(event: Event) {
  files.value = Array.from((event.target as HTMLInputElement).files ?? [])
  resetPreview()
}
function payload() {
  const data = new FormData()
  for (const file of files.value) data.append('files[]', file)
  return data
}
watch(unitSystem, resetPreview)
async function review() {
  resetPreview()
  await run(async () => {
    if (files.value.length > 3 || files.value.some(file => file.size > 2 * 1024 * 1024)) {
      throw new Error('Selecciona hasta tres CSV de 2 MB como máximo cada uno.')
    }
    preview.value = (await api.request<Envelope<MyFitnessPalImportReport>>('/imports/myfitnesspal/preview', 'POST', payload())).data
  })
}
async function importFiles() {
  if (!preview.value?.preview_token || !accepted.value) return
  await run(async () => {
    const data = payload()
    data.append('preview_token', preview.value!.preview_token!)
    data.append('confirmed', '1')
    result.value = (await api.request<Envelope<MyFitnessPalImportReport>>('/imports/myfitnesspal/confirm', 'POST', data)).data
    preview.value = null
    accepted.value = false
  })
}
</script>

<template>
  <section class="panel import-panel mfp-import-panel" aria-labelledby="mfp-import-heading">
    <div>
      <p class="eyebrow">IMPORTAR TUS DATOS</p>
      <h2 id="mfp-import-heading">MyFitnessPal · archivos CSV</h2>
      <p class="muted">Importa tus pesos y resúmenes nutricionales desde la exportación Premium. Revisa los datos antes de guardarlos.</p>
    </div>
    <form class="import-form mfp-import-form" @submit.prevent="review">
      <label>Archivos CSV de MyFitnessPal<input type="file" accept=".csv,text/csv" multiple required :disabled="busy" @change="selectFiles" /><small>Hasta tres archivos de 2 MB cada uno. El CSV de ejercicios se identifica y se omite.</small></label>
      <ul v-if="files.length" class="small"><li v-for="file in files" :key="file.name">{{ file.name }}</li></ul>
      <p class="small muted">Unidad de peso: {{ unit }} · se utiliza tu preferencia guardada en Ajustes.</p>
      <UButton type="submit" color="gray" :loading="busy" :disabled="!files.length">Previsualizar importación</UButton>
    </form>
    <ErrorNotice :error="error" />
    <div v-if="result" class="success-notice" role="status">
      <strong>Importación completada: {{ result.imported }} registros nuevos.</strong>
      <p>Omitidos: {{ result.counts.duplicate }} duplicados, {{ result.counts.conflict }} conflictos y {{ result.counts.repeated_rows }} filas repetidas.</p>
      <div class="row"><NuxtLink class="text-link" to="/body">Ver pesos →</NuxtLink><NuxtLink class="text-link" to="/nutrition">Ver diario →</NuxtLink></div>
    </div>
    <div v-if="preview" class="mfp-import-preview">
      <h3>Revisa la importación</h3>
      <p>{{ preview.counts.new }} nuevos · {{ preview.counts.duplicate }} duplicados · {{ preview.counts.conflict }} conflictos · {{ preview.counts.repeated_rows }} filas repetidas</p>
      <p class="small muted">{{ preview.counts.weights }} pesos y {{ preview.counts.meals }} resúmenes de comidas. Zona de referencia: {{ preview.timezone }}.</p>
      <ul class="small"><li v-for="(file, index) in preview.files" :key="index">{{ fileLabels[file.type] }}: {{ file.rows }} filas{{ file.ignored ? ' · No se guardarán' : '' }}</li></ul>
      <p class="incomplete-note">La exportación contiene totales por comida y fecha, sin alimentos individuales, gramos ni hora. Los resúmenes se sumarán al diario. Los nutrientes vacíos seguirán siendo desconocidos.</p>
      <p class="small muted">Los registros existentes se conservan. Los duplicados y conflictos se omiten; puedes eliminar explícitamente un resumen antiguo del diario antes de volver a importar una versión corregida.</p>
      <div class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Registros del CSV para revisar"><table>
        <caption>Previsualización de {{ preview.total_rows }} registros · página {{ previewPage }}</caption>
        <thead><tr><th>Fecha</th><th>Dato</th><th>Valor</th><th>Resultado</th></tr></thead>
        <tbody><tr v-for="(row, index) in visibleRows" :key="index"><td>{{ calendarDate(row.date) }}</td><td>{{ row.type === 'weight' ? 'Peso' : mealName(row.meal_name) }}</td><td><template v-if="row.type === 'weight'">{{ formatNumber(row.weight_kg) }} kg</template><template v-else><small v-for="(field, key) in nutritionFields" :key="key">{{ field.label }}: {{ formatNutrient(row.nutrition?.[key] ?? null, key) }} {{ field.unit }}</small></template></td><td>{{ statusLabels[row.status] }}<small v-if="row.reason" class="muted">{{ row.reason }}</small></td></tr></tbody>
      </table></div>
      <PaginationControls :page="previewPage" :last="Math.ceil(preview.total_rows / 50)" :total="preview.total_rows" @change="previewPage = $event" />
      <form class="mfp-import-confirm" @submit.prevent="importFiles">
        <label class="checkbox-label"><input v-model="accepted" type="checkbox" required :disabled="busy" /> He revisado los datos y confirmo que pertenecen a mi cuenta.</label>
        <UButton type="submit" :loading="busy" :disabled="!accepted || preview.counts.new === 0">Confirmar importación</UButton>
        <p v-if="preview.counts.new === 0" class="muted small">No hay datos nuevos que guardar.</p>
      </form>
    </div>
  </section>
</template>
