<script setup lang="ts">
const api = useApi()
const { busy, error, run } = useTask()
const saved = ref(false)
const showPasswords = ref(false)
const form = reactive({ current_password: '', password: '', password_confirmation: '' })

async function save() {
  if (busy.value) return
  saved.value = false
  try {
    await run(async () => {
      await api.request('/me/password', 'PATCH', { ...form })
      saved.value = true
    })
  } finally {
    form.current_password = ''
    form.password = ''
    form.password_confirmation = ''
    showPasswords.value = false
  }
}
</script>

<template>
  <form class="panel settings-panel credential-settings" aria-labelledby="password-settings-title" @submit.prevent="save">
    <h2 id="password-settings-title">Seguridad</h2>
    <p class="small muted">Al cambiar la contraseña, seguirás conectado aquí y se cerrarán las sesiones y accesos recordados de otros dispositivos.</p>
    <ErrorNotice :error="error" />
    <p v-if="saved" class="success-notice" role="status">Contraseña actualizada. Las otras sesiones se han cerrado.</p>
    <label>Contraseña actual<input v-model="form.current_password" :type="showPasswords ? 'text' : 'password'" autocomplete="current-password" required maxlength="72" :disabled="busy" /></label>
    <label>Nueva contraseña<input v-model="form.password" :type="showPasswords ? 'text' : 'password'" autocomplete="new-password" required minlength="12" maxlength="72" aria-describedby="new-password-help" :disabled="busy" /></label>
    <p id="new-password-help" class="small muted">Al menos 12 caracteres, con letras y números; máximo 72 bytes. Debe ser distinta de la actual.</p>
    <label>Confirmar nueva contraseña<input v-model="form.password_confirmation" :type="showPasswords ? 'text' : 'password'" autocomplete="new-password" required minlength="12" maxlength="72" :disabled="busy" /></label>
    <label class="checkbox-label"><input v-model="showPasswords" type="checkbox" /> Mostrar contraseñas</label>
    <UButton type="submit" :loading="busy" :disabled="busy">Cambiar contraseña</UButton>
  </form>
</template>
