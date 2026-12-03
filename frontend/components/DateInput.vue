<script setup lang="ts">
import { computed, ref, useAttrs, useId, watch } from 'vue'
import { formatDateInput, parseDateInput, type DateFormat } from '../services/dates'
defineOptions({ inheritAttrs: false })
const props = withDefaults(defineProps<{ modelValue?: string | number | null; withTime?: boolean; format?: DateFormat; label?: string }>(), { modelValue: '', withTime: false, format: undefined, label: undefined })
const emit = defineEmits<{ 'update:modelValue': [value: string]; change: [value: string] }>()
const attrs = useAttrs()
const generatedId = useId()
const fieldId = computed(() => String(attrs.id ?? generatedId))
const { dateFormat } = useDates()
const effectiveFormat = computed(() => props.format ?? dateFormat.value)
const placeholder = computed(() => `${effectiveFormat.value}${props.withTime ? ' HH:mm' : ''}`)
const input = ref<HTMLInputElement>()
const picker = ref<HTMLInputElement>()
const buffer = ref('')
const invalid = ref('')
const touched = ref(false)
const textAttrs = computed(() => Object.fromEntries(Object.entries(attrs).filter(([key]) => !['min', 'max', 'type'].includes(key))))
const canPick = computed(() => ![attrs.readonly, attrs.disabled].some(value => value === '' || value === true))
watch(() => [props.modelValue, effectiveFormat.value], () => {
  buffer.value = formatDateInput(String(props.modelValue ?? ''), effectiveFormat.value, props.withTime)
  invalid.value = ''
  input.value?.setCustomValidity('')
}, { immediate: true })
watch(() => [attrs.min, attrs.max], () => { parse() })
function parse() {
  const value = parseDateInput(buffer.value, effectiveFormat.value, props.withTime)
  invalid.value = value === null ? `Usa ${placeholder.value} e introduce una fecha válida.`
    : value && attrs.min && value < String(attrs.min) ? 'La fecha es anterior al límite permitido.'
      : value && attrs.max && value > String(attrs.max) ? 'La fecha es posterior al límite permitido.' : ''
  input.value?.setCustomValidity(invalid.value)
  return invalid.value ? null : value
}
function commit() {
  touched.value = true
  const value = parse()
  if (value !== null) {
    buffer.value = formatDateInput(value, effectiveFormat.value, props.withTime)
    if (value !== String(props.modelValue ?? '')) {
      emit('update:modelValue', value)
      emit('change', value)
    }
  }
}
function nativePick(event: Event) {
  const value = (event.target as HTMLInputElement).value
  buffer.value = formatDateInput(value, effectiveFormat.value, props.withTime)
  commit()
}
function openCalendar() {
  try { picker.value?.showPicker() } catch { picker.value?.focus(); picker.value?.click() }
}
</script>
<template>
  <div class="date-field">
    <label v-if="label" :for="fieldId">{{ label }}</label>
    <span class="date-input-wrap">
    <input :id="fieldId" ref="input" v-bind="textAttrs" v-model="buffer" type="text" :placeholder="placeholder" :aria-invalid="!!invalid" autocomplete="off" @input="parse" @change="commit" @blur="touched = true" />
    <button v-if="canPick" type="button" class="date-picker-button" aria-label="Abrir calendario" @click.prevent="openCalendar"><span aria-hidden="true">▦</span></button>
    <input ref="picker" class="date-picker-native" :type="withTime ? 'datetime-local' : 'date'" :value="modelValue" :min="attrs.min as string" :max="attrs.max as string" tabindex="-1" aria-hidden="true" @change="nativePick" />
    <small v-if="invalid && touched" class="date-input-error" role="alert">{{ invalid }}</small>
    </span>
    <slot />
  </div>
</template>
