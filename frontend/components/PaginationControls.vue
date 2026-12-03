<script setup lang="ts">
defineProps<{ page: number; last: number; total: number }>()
const emit = defineEmits<{ change: [page: number] }>()
</script>
<template>
  <div class="pagination">
    <span class="muted"
      >{{ total }} registros · Página {{ page }} de {{ last }}</span
    >
    <div class="row">
      <button :disabled="page <= 1" @click="emit('change', page - 1)">
        Anterior</button
      ><button :disabled="page >= last" @click="emit('change', page + 1)">
        Siguiente
      </button>
    </div>
  </div>
</template>
