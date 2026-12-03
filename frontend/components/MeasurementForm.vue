<script setup lang="ts">
import { reactive, ref } from 'vue'
import type { Measurement } from '../types/api'
import type { UnitSystem } from '../services/units'
import { displayUnit } from '../services/units'
import {
  fields,
  sources,
  draftMeasurement,
  measurementPayload,
} from '../services/measurements'
const props = withDefaults(defineProps<{
  measurement?: Measurement | null
  timezone: string
  busy: boolean
  source?: string
  unitSystem?: UnitSystem
}>(), { measurement: null, source: 'manual', unitSystem: 'metric' })
const emit = defineEmits<{
  save: [payload: ReturnType<typeof measurementPayload>]
  cancel: []
}>()
const draft = reactive(
  draftMeasurement(props.measurement || null, props.timezone, props.source, props.unitSystem),
)
const localError = ref('')
function submit() {
  localError.value = ''
  try {
    emit('save', measurementPayload(draft, props.timezone, props.unitSystem))
  } catch (e) {
    localError.value = (e as Error).message
  }
}
</script>
<template>
  <form class="panel form-panel" @submit.prevent="submit">
    <h2>{{ measurement ? 'Editar medición' : 'Nueva medición' }}</h2>
    <p class="muted">
      Introduce al menos una métrica. Deja vacíos los datos que no tengas.
    </p>
    <p v-if="localError" role="alert" class="error-notice">{{ localError }}</p>
    <div class="form-grid">
      <DateInput
          v-model="draft.measurement_date"
          label="Fecha"
          :readonly="measurement?.source_type === 'myfitnesspal_csv'"
          required
        ><small v-if="measurement?.source_type === 'myfitnesspal_csv'">Fecha original del CSV.</small></DateInput>
      <label
        >Procedencia<select v-model="draft.source_type" :disabled="measurement?.source_type === 'myfitnesspal_csv'">
          <option v-for="(label, key) in sources" :key="key" :value="key" :disabled="key === 'myfitnesspal_csv' && measurement?.source_type !== 'myfitnesspal_csv'">
            {{ label }}
          </option>
        </select></label
      ><label v-for="field in fields" :key="field.key"
        >{{ field.label }} ({{ displayUnit(field.unit, unitSystem) }})<input
          v-model="draft[field.key]"
          type="number"
          step="0.01"
          :min="field.key === 'body_fat_percent' ? 0 : 0.01"
          :max="
            field.key === 'body_fat_percent'
              ? 100
              : field.unit === 'kcal'
                ? 15000
                : 1000
          "
      /></label>
    </div>
    <label
      >Notas<textarea v-model="draft.notes" maxlength="5000" rows="3" />
    </label>
    <p class="muted small">
      Las lecturas de bioimpedancia son estimaciones. Una lectura aislada no
      permite deducir cambios musculares.
    </p>
    <div class="row">
      <UButton type="submit" :loading="busy">{{
        measurement ? 'Confirmar cambios' : 'Guardar medición'
      }}</UButton
      ><UButton
        color="gray"
        variant="ghost"
        :disabled="busy"
        @click="emit('cancel')"
        >Cancelar</UButton
      >
    </div>
  </form>
</template>
