<script setup lang="ts">
import type { Envelope, User } from '~/types/api'
import { cmToFeetInches, feetInchesToCm } from '~/services/units'
const { user } = useAuth()
const api = useApi()
const { busy, error, run } = useTask()
const { error: themeError, run: runTheme } = useTask()
const { themeName, toggleTheme } = useTheme()
const route = useRoute()
const router = useRouter()
const sections = [
  { key: 'account', label: 'Cuenta' },
  { key: 'security', label: 'Seguridad' },
  { key: 'appearance', label: 'Apariencia' },
  { key: 'preferences', label: 'Preferencias personales' },
  { key: 'meals', label: 'Comidas importadas' },
] as const
type SettingsSection = typeof sections[number]['key']
const section = computed(() => sections.find(item => item.key === route.query.section)?.key ?? 'account')

async function selectSection(key: SettingsSection) {
  if (key !== section.value) await router.replace({ query: { ...route.query, section: key } })
  revealSelectedTab()
}
function revealSelectedTab() {
  const tab = document.getElementById(`settings-tab-${section.value}`)
  if (tab?.getClientRects().length) tab.scrollIntoView({ block: 'nearest', inline: 'nearest' })
}
async function tabKey(event: KeyboardEvent) {
  const index = sections.findIndex(item => item.key === section.value)
  const next = event.key === 'ArrowRight' ? (index + 1) % sections.length
    : event.key === 'ArrowLeft' ? (index + sections.length - 1) % sections.length
      : event.key === 'Home' ? 0 : event.key === 'End' ? sections.length - 1 : null
  if (next === null) return
  event.preventDefault()
  const key = sections[next]!.key
  await selectSection(key)
  document.getElementById(`settings-tab-${key}`)?.focus({ preventScroll: true })
}
onMounted(revealSelectedTab)
const saved = ref(false)
const initialImperialHeight = cmToFeetInches(user.value?.profile.height_cm ?? null)
const form = reactive({
  height_cm: user.value?.profile.height_cm ?? '',
  height_feet: initialImperialHeight.feet,
  height_inches: initialImperialHeight.inches,
  birth_date: user.value?.profile.birth_date ?? '',
  sex_at_birth: user.value?.profile.sex_at_birth ?? '',
  timezone: user.value?.profile.timezone || 'Europe/Madrid',
  unit_system: user.value?.profile.unit_system || 'metric',
  date_format: user.value?.profile.date_format || 'DD/MM/YYYY',
})
const zones = [...new Set(['UTC', form.timezone, ...Intl.supportedValuesOf('timeZone')])].sort()
watch(
  () => form.unit_system,
  (next, previous) => {
    if (next === 'imperial' && previous === 'metric' && form.height_cm !== '') {
      const converted = cmToFeetInches(Number(form.height_cm))
      form.height_feet = converted.feet
      form.height_inches = converted.inches
    }
    if (next === 'metric' && previous === 'imperial' && (form.height_feet !== '' || form.height_inches !== '')) {
      form.height_cm = Math.round(feetInchesToCm(form.height_feet, form.height_inches) * 100) / 100
    }
  },
)
async function save() {
  await run(async () => {
    const updated = (
      await api.request<Envelope<User>>('/me/profile', 'PATCH', {
        timezone: form.timezone,
        unit_system: form.unit_system,
        date_format: form.date_format,
        birth_date: form.birth_date || null,
        sex_at_birth: form.sex_at_birth || null,
        height_cm:
          form.unit_system === 'imperial'
            ? form.height_feet === '' && form.height_inches === ''
              ? null
              : feetInchesToCm(form.height_feet, form.height_inches)
            : form.height_cm === ''
              ? null
              : Number(form.height_cm),
      })
    ).data
    if (user.value?.id === updated.id) {
      updated.profile.theme = user.value.profile.theme
      updated.profile.uses_site_theme = user.value.profile.uses_site_theme
      updated.profile.imported_meal_names = user.value.profile.imported_meal_names
      user.value.profile = updated.profile
    }
    saved.value = true
  })
}
</script>
<template>
  <div>
    <div class="page-heading">
      <div>
        <p class="eyebrow">TU PERFIL</p>
        <h1>Ajustes</h1>
        <p class="muted">Tu cuenta, seguridad y preferencias personales.</p>
      </div>
    </div>
    <div class="settings-section-picker">
      <label for="settings-section-select">Apartado de ajustes</label>
      <select id="settings-section-select" :value="section" @change="selectSection(($event.target as HTMLSelectElement).value as SettingsSection)">
        <option v-for="item in sections" :key="item.key" :value="item.key">{{ item.label }}</option>
      </select>
    </div>
    <div class="settings-tabs" role="tablist" aria-label="Apartados de ajustes" @keydown="tabKey">
      <button v-for="item in sections" :id="`settings-tab-${item.key}`" :key="item.key" type="button" role="tab" :aria-selected="section === item.key" :aria-controls="`settings-panel-${item.key}`" :tabindex="section === item.key ? 0 : -1" @click="selectSection(item.key)">{{ item.label }}</button>
    </div>
    <section v-show="section === 'account'" id="settings-panel-account" role="tabpanel" aria-labelledby="settings-tab-account" tabindex="0">
      <AccountSettings />
    </section>
    <section v-show="section === 'security'" id="settings-panel-security" role="tabpanel" aria-labelledby="settings-tab-security" tabindex="0">
      <PasswordSettings />
    </section>
    <section v-show="section === 'appearance'" id="settings-panel-appearance" role="tabpanel" aria-labelledby="settings-tab-appearance" tabindex="0">
      <section class="panel settings-panel theme-settings" aria-label="Apariencia">
        <h2>Apariencia</h2>
        <p class="muted">Tema actual: {{ themeName }}. Tu elección se guarda en tu cuenta.</p>
        <ErrorNotice :error="themeError" />
        <div class="row">
          <ThemeToggle @toggle="runTheme(toggleTheme)" />
          <NuxtLink to="/style-lab" class="button-link">Probar estilos</NuxtLink>
        </div>
      </section>
    </section>
    <section v-show="section === 'preferences'" id="settings-panel-preferences" role="tabpanel" aria-labelledby="settings-tab-preferences" tabindex="0">
      <form class="panel settings-panel" aria-labelledby="personal-preferences-title" @submit.prevent="save">
        <h2 id="personal-preferences-title">Preferencias personales</h2>
        <ErrorNotice :error="error" />
        <p v-if="saved" class="success-notice" role="status">Perfil guardado.</p>
        <label v-if="form.unit_system === 'metric'"
          >Altura (cm, opcional)<input
            v-model="form.height_cm"
            type="number"
            step="0.01"
            min="0.01"
            max="300"
          /><small
            >Se utiliza para calcular el IMC cuando hay un peso registrado.</small
          ></label
        ><fieldset v-else class="height-fields">
          <legend>Altura (opcional)</legend>
          <label>Pies<input v-model="form.height_feet" type="number" min="1" max="9" step="1" /></label>
          <label>Pulgadas<input v-model="form.height_inches" type="number" min="0" max="11.99" step="0.01" /></label>
          <small>Se guarda internamente en centímetros para mantener el histórico coherente.</small>
        </fieldset>
        <DateInput
            v-model="form.birth_date"
            label="Fecha de nacimiento (opcional)"
            :format="form.date_format"
            min="1900-01-01"
            :max="new Date().toISOString().slice(0, 10)"
          />
        <label
          >Sexo al nacer (opcional)<select v-model="form.sex_at_birth">
            <option value="">Prefiero no indicarlo</option>
            <option value="female">Femenino</option>
            <option value="male">Masculino</option>
            <option value="intersex">Intersexual</option>
            <option value="prefer_not_to_say">Prefiero no responder</option>
          </select><small>Solo se conserva como dato de perfil; FitOS no genera diagnósticos ni recomendaciones automáticas.</small></label
        ><label
          >Zona horaria<select v-model="form.timezone">
            <option v-for="zone in zones" :key="zone" :value="zone">
              {{ zone }}
            </option></select
          ><small
            >Las horas de las mediciones se introducen y muestran en esta
            zona.</small
          ></label
        ><label
          >Formato de fecha<select v-model="form.date_format"><option value="DD/MM/YYYY">DD/MM/YYYY</option><option value="MM/DD/YYYY">MM/DD/YYYY</option></select><small>Se aplica a todas las fechas y selectores de la aplicación.</small></label
        ><label
          >Unidades<select v-model="form.unit_system">
            <option value="metric">Métricas (kg, cm)</option>
            <option value="imperial">Imperiales (lb, in)</option>
          </select></label
        ><UButton type="submit" :loading="busy"
          >Confirmar cambios de perfil</UButton
        >
      </form>
    </section>
    <section v-show="section === 'meals'" id="settings-panel-meals" role="tabpanel" aria-labelledby="settings-tab-meals" tabindex="0">
      <ImportedMealNames />
    </section>
  </div>
</template>
