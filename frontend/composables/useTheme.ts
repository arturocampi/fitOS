import type { Envelope, User } from '~/types/api'

export function useTheme() {
  const colorMode = useColorMode()
  const { user } = useAuth()
  const api = useApi()
  const savingTheme = useState('saving-theme', () => false)
  const isLight = computed(() => colorMode.value === 'light')
  const themeName = computed(() => isLight.value ? 'Claro esencial' : 'FitOS actual')
  const chartColors = computed(() => isLight.value
    ? { text: '#526477', line: '#d6e0e9', accent: '#036b91', background: '#ffffff', foreground: '#152536', macros: ['#036b91', '#a96b00', '#b72c72'] }
    : { text: '#9ca3af', line: '#253044', accent: '#42c5f5', background: '#111827', foreground: '#f9fafb', macros: ['#42c5f5', '#fbbf24', '#f472b6'] })
  async function toggleTheme() {
    if (!user.value || savingTheme.value) return
    savingTheme.value = true
    try {
      const response = await api.request<Envelope<User>>('/me/profile', 'PATCH', { theme: isLight.value ? 'dark' : 'light' })
      // Merge only this preference so simultaneous profile saves cannot replace
      // other, newer preferences in client state.
      if (user.value?.id === response.data.id) {
        user.value.profile.theme = response.data.profile.theme
        user.value.profile.uses_site_theme = response.data.profile.uses_site_theme
      }
    } finally {
      savingTheme.value = false
    }
  }
  return { isLight, themeName, chartColors, savingTheme, toggleTheme }
}
