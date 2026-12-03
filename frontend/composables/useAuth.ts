import type { Envelope, User } from '~/types/api'
export function useAuth() {
  const user = useState<User | null>('user', () => null)
  const api = useApi()
  async function refresh() {
    user.value = (await api.request<Envelope<User>>('/me')).data
  }
  async function logout() {
    await api.request('/logout', 'POST')
    user.value = null
    await navigateTo('/login')
  }
  return {
    user,
    refresh,
    logout,
    timezone: computed(() => user.value?.profile.timezone || 'Europe/Madrid'),
    unitSystem: computed(() => user.value?.profile.unit_system || 'metric'),
  }
}
