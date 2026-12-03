<script setup lang="ts">
import { computed } from 'vue'
import { ApiError } from '../services/api'
const props = defineProps<{ error: unknown }>()
const message = computed(() =>
  props.error instanceof Error ? props.error.message : 'Ha ocurrido un error.',
)
const details = computed(() =>
  props.error instanceof ApiError
    ? Object.values(props.error.errors).flat()
    : [],
)
const expired = computed(
  () => props.error instanceof ApiError && props.error.status === 401,
)
</script>
<template>
  <div v-if="error" class="error-notice" role="alert">
    <strong>{{ message }}</strong>
    <ul v-if="details.length">
      <li v-for="detail in details" :key="detail">{{ detail }}</li>
    </ul>
    <NuxtLink v-if="expired" to="/login">Iniciar sesión</NuxtLink>
  </div>
</template>
