<script setup lang="ts">
const { isLight, savingTheme } = useTheme()
defineEmits<{ toggle: [] }>()
</script>
<template>
  <button type="button" class="nav-icon-button theme-toggle" :disabled="savingTheme" :aria-busy="savingTheme" :aria-label="isLight ? 'Cambiar a FitOS actual' : 'Cambiar a Claro esencial'" :title="isLight ? 'Cambiar a FitOS actual (oscuro)' : 'Cambiar a Claro esencial (claro)'" @click="$emit('toggle')">
    <svg v-if="!isLight" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" /></svg>
    <svg v-else viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5Z" /></svg>
    <span>{{ isLight ? 'Tema oscuro' : 'Tema claro' }}</span>
  </button>
</template>
