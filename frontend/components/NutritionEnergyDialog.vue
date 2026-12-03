<script setup lang="ts">
import type { NutritionDaily } from '~/types/api'
import { dailyMealEnergy, energyMacros } from '~/services/nutritionEnergy'
import { formatNumber } from '~/services/measurements'
const props = defineProps<{ daily: NutritionDaily }>()
const { calendarDate } = useDates()
const emit = defineEmits<{ close: [] }>()
const dialog = ref<HTMLDialogElement>()
const rows = computed(() => dailyMealEnergy(props.daily))
let previousOverflow = ''
function close() { dialog.value?.close(); emit('close') }
onMounted(() => {
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  dialog.value?.showModal()
})
onBeforeUnmount(() => { dialog.value?.close(); document.body.style.overflow = previousOverflow })
</script>
<template>
  <dialog ref="dialog" class="nutrition-energy-dialog" aria-labelledby="nutrition-energy-title" @cancel.prevent="close" @click="($event.target === dialog) && close()">
    <div class="section-heading"><div><h2 id="nutrition-energy-title">Calorías por comida</h2><p class="muted">{{ calendarDate(daily.date) }}</p></div><button type="button" class="nutrition-dialog-close" autofocus @click="close">Cerrar gráfico</button></div>
    <p class="energy-daily-total">Total registrado: <strong>{{ formatNumber(daily.nutrition_totals.energy_kcal) }} kcal</strong></p>
    <template v-if="rows.length">
      <NutritionEnergyChart :rows="rows" />
      <p class="small muted">Las barras muestran energía estimada: proteínas y carbohidratos, 4 kcal/g; grasas, 9 kcal/g. Puede diferir de las kcal declaradas, que se conservan en el total y la tabla.</p>
      <p v-if="rows.some(row => energyMacros.some(macro => row[macro.key] === null))" class="incomplete-note">Hay macros desconocidos. Su segmento no se dibuja y las barras afectadas son parciales; los valores desconocidos no se sustituyen por cero.</p>
      <div class="table-scroll"><table><caption>Valores del gráfico</caption><thead><tr><th>Comida</th><th>Registros</th><th>Kcal registradas</th><th v-for="macro in energyMacros" :key="macro.key">{{ macro.label }} (g)</th></tr></thead><tbody><tr v-for="row in rows" :key="row.id"><th>{{ row.label }}</th><td>{{ row.records }}</td><td>{{ formatNumber(row.kcal) }}</td><td v-for="macro in energyMacros" :key="macro.key">{{ formatNumber(row[macro.key]) }}</td></tr></tbody></table></div>
    </template>
    <EmptyState v-else title="Sin datos para el gráfico" description="Registra una ingesta o importa comidas para consultar sus kcal." />
  </dialog>
</template>
