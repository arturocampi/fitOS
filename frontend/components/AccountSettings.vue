<script setup lang="ts">
import type { Envelope, User } from '~/types/api'

const { user } = useAuth()
const api = useApi()
const { busy, error, run } = useTask()
const saved = ref(false)
const showPassword = ref(false)
const form = reactive({ name: user.value?.name ?? '', email: user.value?.email ?? '', current_password: '' })
const emailChanged = computed(() => form.email.trim().toLowerCase() !== user.value?.email)

async function save() {
  if (busy.value) return
  saved.value = false
  try {
    await run(async () => {
      const { data } = await api.request<Envelope<User>>('/me/account', 'PATCH', {
        name: form.name,
        email: form.email,
        ...(emailChanged.value ? { current_password: form.current_password } : {}),
      })
      if (user.value?.id === data.id) {
        user.value.name = data.name
        user.value.email = data.email
      }
      form.name = data.name
      form.email = data.email
      saved.value = true
    })
  } finally {
    form.current_password = ''
    showPassword.value = false
  }
}
</script>

<template>
  <form class="panel settings-panel credential-settings" aria-labelledby="account-settings-title" @submit.prevent="save">
    <h2 id="account-settings-title">Cuenta</h2>
    <ErrorNotice :error="error" />
    <p v-if="saved" class="success-notice" role="status">Datos de cuenta guardados.</p>
    <label>Nombre<input v-model="form.name" autocomplete="name" required maxlength="100" :disabled="busy" /></label>
    <label>Correo electrónico<input v-model="form.email" type="email" autocomplete="username" required maxlength="254" :disabled="busy" /></label>
    <template v-if="emailChanged">
      <p class="small muted">El nuevo correo se aplicará al guardar y lo usarás para iniciar sesión. Confirma tu contraseña actual.</p>
      <label>Contraseña actual para cambiar el correo<input v-model="form.current_password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" required maxlength="72" :disabled="busy" /></label>
      <label class="checkbox-label"><input v-model="showPassword" type="checkbox" /> Mostrar contraseña</label>
    </template>
    <UButton type="submit" :loading="busy" :disabled="busy">Guardar datos de cuenta</UButton>
  </form>
</template>
