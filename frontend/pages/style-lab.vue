<script setup lang="ts">
import { stylePresets, type StylePreset, type PreviewDensity } from '~/services/styleLab'
const route = useRoute()
const router = useRouter()
const update = (query: Record<string, string>) => router.replace({ query: { ...route.query, ...query } })
const selected = computed<StylePreset>({
  get: () => stylePresets.find(preset => preset.id === route.query.style)?.id ?? 'paper',
  set: value => { void update({ style: value }) },
})
const density = computed<PreviewDensity>({
  get: () => route.query.density === 'comfortable' ? 'comfortable' : 'compact',
  set: value => { void update({ density: value }) },
})
const compare = computed({ get: () => route.query.compare !== 'off', set: value => { void update({ compare: value ? 'on' : 'off' }) } })
const mobile = computed({ get: () => route.query.viewport === 'mobile', set: value => { void update({ viewport: value ? 'mobile' : 'auto' }) } })
const selectedName = computed(() => stylePresets.find(preset => preset.id === selected.value)!.name)
</script>

<template>
  <div class="style-lab">
    <div class="page-heading">
      <div><p class="eyebrow">EXPLORA EL DISEÑO</p><h1>Laboratorio de estilos</h1><p class="muted">Compara distintas direcciones visuales antes de elegir.</p></div>
      <NuxtLink to="/settings" class="button-link">Volver a Ajustes</NuxtLink>
    </div>
    <p class="style-lab-notice">Los estilos solo afectan a estas vistas previas. Todos los valores son datos de ejemplo; tu diseño actual y tus registros se conservan.</p>
    <fieldset class="style-lab-presets">
      <legend>1. Elige un estilo para probar</legend>
      <label v-for="preset in stylePresets" :key="preset.id" class="style-lab-preset" :class="{ selected: selected === preset.id }">
        <div class="style-lab-preset-title"><input v-model="selected" type="radio" name="preview-style" :value="preset.id" /><strong>{{ preset.name }}</strong></div>
        <span class="style-lab-swatches" aria-hidden="true"><span v-for="color in preset.swatches" :key="color" :style="{ backgroundColor: color }" /></span>
        <small>{{ preset.description }}</small>
      </label>
    </fieldset>
    <section class="panel style-lab-controls" aria-label="Opciones de vista previa">
      <label>Densidad<select v-model="density" aria-label="Densidad"><option value="compact">Compacta</option><option value="comfortable">Espaciosa</option></select></label>
      <label>Anchura de la prueba<select :value="mobile ? 'mobile' : 'auto'" aria-label="Anchura de la prueba" @change="mobile = ($event.target as HTMLSelectElement).value === 'mobile'"><option value="auto">Adaptable al espacio</option><option value="mobile">Móvil · 360 px</option></select></label>
      <label class="checkbox-label"><input v-model="compare" type="checkbox" />Comparar con el actual</label>
    </section>
    <div class="style-lab-comparison" :class="{ 'style-lab-comparing': compare }">
      <section v-if="compare" class="style-lab-column" aria-labelledby="current-style-title">
        <div class="style-lab-preview-heading"><h2 id="current-style-title">Referencia · FitOS actual</h2><span>Compacta</span></div>
        <StylePreview preset="current" density="compact" :mobile="mobile" />
      </section>
      <section class="style-lab-column" aria-labelledby="candidate-style-title">
        <div class="style-lab-preview-heading"><h2 id="candidate-style-title">Prueba · {{ selectedName }}</h2><span>{{ density === 'compact' ? 'Compacta' : 'Espaciosa' }}</span></div>
        <StylePreview :preset="selected" :density="density" :mobile="mobile" />
      </section>
    </div>
    <p class="small muted style-lab-help">Desactiva la comparación para ampliar el diseño. Puedes guardar o compartir la dirección de esta página para volver a la misma combinación.</p>
  </div>
</template>

<style src="~/assets/style-lab/base.css"></style>
<style src="~/assets/style-lab/current.css"></style>
<style src="~/assets/style-lab/paper.css"></style>
<style src="~/assets/style-lab/graphite.css"></style>
<style src="~/assets/style-lab/sand.css"></style>
