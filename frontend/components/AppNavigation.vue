<script setup lang="ts">
import { navigationGroups, administrationGroup, canonicalPage } from '~/services/navigation'
const { user } = useAuth()
const groups = computed(() => user.value?.role === 'admin' ? [...navigationGroups, administrationGroup] : navigationGroups)
defineProps<{ dismissible?: boolean }>()
const emit = defineEmits<{ navigate: []; close: [] }>()
</script>

<template>
  <div class="sidebar-header">
    <NuxtLink to="/dashboard" class="brand" @click="emit('navigate')">
      <img class="brand-icon" src="/favicon.svg" alt="" width="40" height="40" />
      Fit<span>OS</span>
    </NuxtLink>
    <button v-if="dismissible" type="button" class="nav-icon-button" aria-label="Cerrar menú" autofocus @click="emit('close')">
      <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
    </button>
  </div>
  <nav aria-label="Navegación principal">
    <div v-for="group in groups" :key="group.label" class="nav-group">
      <p class="nav-group-label">{{ group.label }}</p>
      <NuxtLink
        v-for="link in group.links" :key="link.to" :to="link.to"
        :class="{ active: canonicalPage($route.path) === link.to }" @click="emit('navigate')">
        <span aria-hidden="true">{{ link.mark }}</span>{{ link.label }}
      </NuxtLink>
    </div>
  </nav>
</template>
