<script setup lang="ts">
import { formatDateInput } from '~/services/dates'
import type { Document, DocumentExtractionPreview, DocumentImportResult, Envelope } from '~/types/api'
import { fields, measurementPayload } from '~/services/measurements'
import { displayUnit } from '~/services/units'
import { extractionDraft } from '~/services/documentExtraction'

const props = defineProps<{ document: Document }>()
const emit = defineEmits<{ imported: [result: DocumentImportResult] }>()
const api = useApi()
const { dateFormat } = useDates()
const { timezone, unitSystem } = useAuth()
const { busy, error, run } = useTask()
const preview = ref<DocumentExtractionPreview | null>(null)
const draft = reactive<Record<string, string | number>>({})
const confirmed = ref(false)
const completeLinked = ref(false)

async function extract() {
  preview.value = null
  confirmed.value = false
  completeLinked.value = false
  await run(async () => {
    const result = (await api.request<Envelope<DocumentExtractionPreview>>(`/documents/${props.document.id}/extraction`, 'POST')).data
    Object.assign(draft, extractionDraft(result, unitSystem.value))
    preview.value = result
  })
}

async function importMeasurement() {
  if (!preview.value || !confirmed.value) return
  await run(async () => {
    const result = (await api.request<Envelope<DocumentImportResult>>(`/documents/${props.document.id}/import`, 'POST', {
      ...measurementPayload(draft, timezone.value, unitSystem.value),
      preview_token: preview.value!.preview_token,
      review_confirmed: confirmed.value,
      complete_linked: completeLinked.value,
    })).data
    emit('imported', result)
    preview.value = null
  })
}
</script>

<template>
  <section class="pdf-extraction" aria-labelledby="pdf-extraction-heading">
    <h3 id="pdf-extraction-heading">Lectura de composición corporal</h3>
    <p class="muted">Compatible con el PDF de Arboleaf de este formato. La lectura se procesa en el servidor local y prepara un borrador para que lo revises.</p>
    <UButton color="gray" :loading="busy" :disabled="busy" @click="extract">Leer PDF y preparar medición</UButton>
    <p v-if="busy && !preview" class="small muted" role="status">Leyendo el PDF. Puede tardar unos segundos…</p>
    <ErrorNotice :error="error" />
    <form v-if="preview" class="extraction-form" @submit.prevent="importMeasurement">
      <h3>Revisa los datos detectados</h3>
      <ul class="incomplete-note"><li v-for="warning in preview.warnings" :key="warning">{{ warning }}</li></ul>
      <p v-if="preview.same_day_measurements" class="incomplete-note">Ya tienes {{ preview.same_day_measurements }} mediciones en ese día. Comprueba que no estés registrando la misma lectura. Si coincide el instante y los valores, se vinculará la existente.</p>
      <p v-if="preview.linked_measurement_id" class="small muted">Este informe está vinculado a la medición #{{ preview.linked_measurement_id }}. Se conservan sus valores existentes y se proponen los campos vacíos leídos del PDF.</p>
      <div class="form-grid">
        <DateInput v-model="draft.measured_at" label="Fecha y hora del informe" required with-time><small>Zona: {{ preview.timezone }}. Comprueba que coincide con la del informe.</small><small v-if="preview.evidence.measured_at">Leído del PDF: {{ formatDateInput(preview.measured_local ?? '', dateFormat, true) }}</small></DateInput>
        <label v-for="field in fields" :key="field.key">{{ field.label }} ({{ displayUnit(field.unit, unitSystem) }})<input v-model="draft[field.key]" type="number" step="0.01" :min="field.key === 'body_fat_percent' ? 0 : 0.01" :max="field.key === 'body_fat_percent' ? 100 : field.unit === 'kcal' ? 15000 : 1000" /><small v-if="preview.evidence[field.key]">Leído del PDF: {{ preview.evidence[field.key]!.text }} {{ preview.evidence[field.key]!.unit === 'L' ? '' : preview.evidence[field.key]!.unit }} · {{ preview.evidence[field.key]!.status === 'unit_mismatch' ? 'unidad incompatible: revisa' : preview.evidence[field.key]!.status === 'inconsistent' ? 'dato inconsistente: revisa' : 'pendiente de tu revisión' }}</small><small v-else>Sin dato extraído. Déjalo vacío si no lo conoces.</small></label>
      </div>
      <label>Notas de la medición<textarea v-model="draft.notes" maxlength="5000" rows="2" /></label>
      <p class="muted small">La bioimpedancia ofrece estimaciones. Esta importación registra valores del informe y no modifica tu perfil ni tus objetivos.</p>
      <label class="checkbox-label"><input v-model="confirmed" type="checkbox" required /> He contrastado la fecha, unidades y valores con el PDF y confirmo su importación.</label>
      <label v-if="preview.linked_measurement_id" class="checkbox-label"><input v-model="completeLinked" type="checkbox" required /> Confirmo completar los campos vacíos de la medición vinculada, conservando su fecha y los valores existentes.</label>
      <div class="row"><UButton type="submit" :loading="busy" :disabled="!confirmed || busy || !!preview.linked_measurement_id && !completeLinked">Confirmar e importar medición</UButton><UButton type="button" color="gray" variant="ghost" :disabled="busy" @click="preview = null; confirmed = false">Descartar borrador</UButton></div>
    </form>
  </section>
</template>
