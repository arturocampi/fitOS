<script setup lang="ts">
import type { Envelope, User } from '~/types/api'
const { user } = useAuth()
const api = useApi()
const { busy, error, run } = useTask()
const register = ref(false)
const showPassword = ref(false)
const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  remember: false,
})
async function submit() {
  await run(async () => {
    user.value = (
      await api.request<Envelope<User>>(
        register.value ? '/register' : '/login',
        'POST',
        form,
      )
    ).data
    await navigateTo('/dashboard')
  })
}
function toggleMode() { register.value = !register.value; error.value = null }
</script>
<template>
  <div class="auth-card">
    <div class="brand">
      <img class="brand-icon" src="/favicon.svg" alt="" width="40" height="40" /> Fit<span>OS</span>
    </div>
    <p class="eyebrow">TU EVOLUCIÓN, CON PERSPECTIVA</p>
    <h1>{{ register ? 'Crea tu espacio.' : 'Vuelve a tu ritmo.' }}</h1>
    <p class="muted">
      Tus mediciones, objetivos e informes.<br />Juntos, en un espacio privado.
    </p>
    <ErrorNotice :error="error" />
    <form @submit.prevent="submit">
      <label v-if="register"
        >Nombre<input
          v-model="form.name"
          autocomplete="name"
          required
          maxlength="100" /></label
      ><label
        >Correo electrónico<input
          v-model="form.email"
          type="email"
          autocomplete="email"
          required /></label
      ><label
        >Contraseña<input
          v-model="form.password"
          :type="showPassword ? 'text' : 'password'"
          :autocomplete="register ? 'new-password' : 'current-password'"
          required
          :minlength="register ? 12 : 1"
          maxlength="72"
      /></label>
      <p v-if="register" class="small muted">
        Al menos 12 caracteres, con letras y números.
      </p>
      <label v-if="register"
        >Confirmar contraseña<input
          v-model="form.password_confirmation"
          :type="showPassword ? 'text' : 'password'"
          autocomplete="new-password"
          required /></label
      ><label class="checkbox-label"
        ><input v-model="showPassword" type="checkbox" /> Mostrar contraseña</label
      ><label v-if="!register" class="checkbox-label"
        ><input v-model="form.remember" type="checkbox" /> Mantener la sesión
        iniciada</label
      ><UButton type="submit" block size="lg" :loading="busy">{{
        register ? 'Crear cuenta' : 'Iniciar sesión'
      }}</UButton>
    </form>
    <button
      class="text-button auth-toggle"
      @click="toggleMode"
    >
      {{ register ? 'Ya tengo cuenta' : 'Crear una cuenta' }}
    </button>
    <p class="small muted">
      Sin recomendaciones automáticas. Tú decides qué registrar.
    </p>
  </div>
</template>
