<script setup lang="ts">
import type { Envelope, User } from '~/types/api'
const { user } = useAuth()
const api = useApi()
const { busy, error, run } = useTask()
const names = ref<string[]>([])
const aliases = reactive<Record<string, string>>(Object.create(null))
const saved = ref(false)
onMounted(() => run(async () => {
  names.value = (await api.request<Envelope<string[]>>('/me/imported-meal-names')).data
  for (const name of names.value) {
    const alias = user.value?.profile.imported_meal_names?.[name]
    aliases[name] = typeof alias === 'string' ? alias : ''
  }
}))
async function save() {
  await run(async () => {
    const updated = (await api.request<Envelope<User>>('/me/profile', 'PATCH', {
      imported_meal_names: { ...user.value?.profile.imported_meal_names, ...Object.fromEntries(names.value.map(name => [name, aliases[name]?.trim() || null])) },
    })).data
    if (user.value?.id === updated.id) user.value.profile.imported_meal_names = updated.profile.imported_meal_names
    saved.value = true
  })
}
</script>
<template>
  <section class="panel meal-name-settings" aria-labelledby="meal-names-heading">
    <h2 id="meal-names-heading">Nombres de comidas importadas</h2>
    <p class="muted">Personaliza los nombres que llegaron desde MyFitnessPal. Si dejas un campo vacío, se mostrará el nombre original del CSV.</p>
    <ErrorNotice :error="error" />
    <LoadingState v-if="busy && !names.length" />
    <form v-if="names.length" @submit.prevent="save"><div class="form-grid"><label v-for="(name, index) in names" :key="name" :for="`meal-alias-${index}`">{{ name }}<input :id="`meal-alias-${index}`" v-model="aliases[name]" maxlength="150" :placeholder="name" /></label></div><UButton type="submit" :loading="busy">Guardar nombres de comidas</UButton></form>
    <p v-else-if="!busy" class="muted">Aparecerán aquí las comidas cuando importes tu primer CSV de nutrición.</p>
    <p v-if="saved" class="success-notice" role="status">Nombres de comidas guardados.</p>
  </section>
</template>
