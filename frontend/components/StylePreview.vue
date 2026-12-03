<script setup lang="ts">
import { stylePresets, type StylePreset, type PreviewDensity } from '~/services/styleLab'
import { formatNumber } from '~/services/measurements'
import { displayUnit, toDisplay } from '~/services/units'
const props = defineProps<{ preset: StylePreset; density: PreviewDensity; mobile: boolean }>()
const { unitSystem } = useAuth()
const { calendarDate } = useDates()
const presetName = computed(() => stylePresets.find(preset => preset.id === props.preset)!.name)
const weight = (value: number) => `${formatNumber(toDisplay(value, 'kg', unitSystem.value))} ${displayUnit('kg', unitSystem.value)}`
const routine = ref('Tren superior')
const confirmation = ref(false)
const rows = [
  { date: '2026-01-20', weight: 78.4, fat: '19,2' },
  { date: '2026-01-18', weight: 78.6, fat: '19,4' },
  { date: '2026-01-16', weight: 78.8, fat: '19,5' },
]
</script>

<template>
  <div class="style-preview" :class="{ 'style-preview-mobile': mobile }" :data-preset="preset" :data-density="density" role="region" :aria-label="`Vista previa: ${presetName}`">
    <div class="preview-shell">
      <div class="preview-sidebar" aria-hidden="true">
        <div class="preview-brand">Fit<span>OS</span></div>
        <span class="preview-nav-active">◫ Resumen</span>
        <span>◎ Mi cuerpo</span><span>◇ Rutinas</span><span>◷ Diario</span><span>⚙ Ajustes</span>
      </div>
      <div class="preview-workspace">
        <div class="preview-topbar"><span class="preview-mobile-brand">☰ FitOS</span><span>Mi espacio / Resumen</span><span class="preview-sample-label">Ejemplo</span></div>
        <div class="preview-content">
          <div class="preview-heading"><div><p class="preview-eyebrow">TU ACTIVIDAD, DE UN VISTAZO</p><h3>Tu evolución</h3><p>Un espacio para cada pequeño avance.</p></div><span class="preview-pill">Esta semana</span></div>
          <div class="preview-metrics">
            <article class="preview-card"><p>Peso</p><strong>{{ weight(78.4) }}</strong><small>Último registro de ejemplo</small></article>
            <article class="preview-card"><p>Proteínas</p><strong>124 <small>g</small></strong><small>Registradas hoy · ejemplo</small></article>
          </div>
          <section class="preview-card preview-chart-card">
            <div class="preview-section-heading"><h4>Tendencia corporal</h4><span>Últimos registros</span></div>
            <svg class="preview-chart" viewBox="0 0 400 120" role="img" :aria-label="`Gráfico de ejemplo: tendencia del peso descendente de ${weight(78.8)} a ${weight(78.4)}`">
              <path class="preview-chart-grid" d="M10 20H390M10 60H390M10 100H390" />
              <path class="preview-chart-area" d="M10 28 70 40 130 34 190 62 250 58 310 80 390 94V110H10Z" />
              <path class="preview-chart-line" d="M10 28 70 40 130 34 190 62 250 58 310 80 390 94" />
              <circle cx="390" cy="94" r="4" />
            </svg>
            <div class="preview-chart-labels"><span>{{ calendarDate('2026-01-16') }}</span><span>{{ calendarDate('2026-01-20') }}</span></div>
          </section>
          <section class="preview-card preview-history">
            <div class="preview-section-heading"><h4>Histórico de pesos</h4><span class="preview-pill">3 registros</span></div>
            <div class="preview-table-scroll" tabindex="0" role="region" aria-label="Tabla de pesos de ejemplo">
              <table><thead><tr><th>Fecha</th><th>Peso</th><th>Grasa</th><th>Origen</th></tr></thead><tbody><tr v-for="row in rows" :key="row.date"><td>{{ calendarDate(row.date) }}</td><td>{{ weight(row.weight) }}</td><td>{{ row.fat }} %</td><td><span class="preview-pill">Manual</span></td></tr></tbody></table>
            </div>
          </section>
          <form class="preview-card preview-form" @submit.prevent="confirmation = true">
            <h4>Prueba los controles</h4>
            <label>Nombre de la rutina<input v-model="routine" required maxlength="150" @input="confirmation = false" /></label>
            <div class="preview-form-actions"><button class="preview-primary" type="submit">Probar botón</button><button class="preview-secondary" type="button" @click="routine = 'Tren superior'; confirmation = false">Restablecer</button></div>
            <p v-if="confirmation" class="preview-success" role="status">Así se vería la confirmación. Es una prueba visual.</p>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>
