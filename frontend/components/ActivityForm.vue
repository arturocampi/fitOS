<script setup lang="ts">
import type { ActivityRecord } from '~/types/api'
import { activityDraft, activityPayload, cardioTypes, sleepQualities, sleepDraftDuration, type ActivityKind } from '~/services/activity'
import { formatNumber } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
const props = defineProps<{ kind: ActivityKind; record: ActivityRecord | null; busy: boolean }>()
const emit = defineEmits<{ save: [payload: ReturnType<typeof activityPayload>]; cancel: [] }>()
const { timezone, unitSystem } = useAuth()
const draft = reactive(activityDraft(props.record, timezone.value, unitSystem.value))
const localError = ref('')
const duration = computed(() => sleepDraftDuration(draft, timezone.value))
function submit() {
  localError.value = ''
  try { emit('save', activityPayload(props.kind, draft, timezone.value, unitSystem.value, props.record)) }
  catch (error) { localError.value = (error as Error).message }
}
</script>
<template>
  <form class="panel activity-form" @submit.prevent="submit">
    <h2>{{ record ? 'Editar registro' : 'Nuevo registro' }} · {{ kind === 'steps' ? 'pasos' : kind === 'cardio' ? 'cardio' : 'sueño' }}</h2>
    <p class="muted">Entrada manual{{ kind === 'steps' ? ' por fecha local.' : ` · zona horaria: ${timezone}.` }}</p>
    <p v-if="localError" class="error-notice" role="alert">{{ localError }}</p>
    <div class="form-grid">
      <template v-if="kind === 'steps'">
        <DateInput v-model="draft.logged_on" label="Fecha" required />
        <label>Pasos<input v-model="draft.steps" type="number" required min="0" max="200000" step="1" /><small>Cero es un registro válido. Solo puede haber un registro por día.</small></label>
      </template>
      <template v-else>
        <label v-if="kind === 'cardio'">Tipo de cardio<select v-model="draft.activity_type"><option v-for="(label, value) in cardioTypes" :key="value" :value="value">{{ label }}</option></select></label>
        <DateInput v-model="draft.started_at" :label="kind === 'cardio' ? 'Inicio del cardio' : 'Inicio del sueño'" required with-time />
        <template v-if="kind === 'cardio'">
          <label>Duración (min)<input v-model="draft.duration_minutes" type="number" required min="0.01" max="1440" step="any" /></label>
          <label>Distancia ({{ displayUnit('km', unitSystem) }}, opcional)<input v-model="draft.distance" type="number" min="0" :max="toDisplay(2000, 'km', unitSystem) ?? 2000" step="any" /></label>
          <label>Pulso medio (lpm, opcional)<input v-model="draft.average_heart_rate" type="number" min="30" max="250" step="1" /></label>
          <label>Pulso máximo (lpm, opcional)<input v-model="draft.maximum_heart_rate" type="number" min="30" max="250" step="1" /></label>
        </template>
        <template v-else>
          <DateInput v-model="draft.ended_at" label="Fin del sueño" required with-time />
          <label>Calidad percibida (opcional)<select v-model="draft.quality"><option value="">Sin indicar</option><option v-for="(label, value) in sleepQualities" :key="value" :value="value">{{ value }} · {{ label }}</option></select></label>
        </template>
      </template>
    </div>
    <p v-if="kind === 'sleep'" class="small muted">Duración calculada: {{ duration === null ? '—' : `${formatNumber(duration / 3600)} h` }}. Se cuenta en el día en que termina, también si cruza medianoche.</p>
    <label>Notas (opcional)<textarea v-model="draft.notes" rows="2" maxlength="5000" /></label>
    <div class="row"><UButton type="submit" :loading="busy" :disabled="busy">{{ record ? 'Confirmar cambios' : 'Guardar registro' }}</UButton><UButton type="button" color="gray" variant="ghost" :disabled="busy" @click="emit('cancel')">Cancelar</UButton></div>
  </form>
</template>
