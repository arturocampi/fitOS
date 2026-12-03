import type { Envelope } from '~/types/api'

export function useSiteSettings() {
  const site = useState<{ default_theme: 'dark' | 'light' }>('site-settings', () => ({ default_theme: 'dark' }))
  const api = useApi()
  async function refreshSite() {
    site.value = (await api.request<Envelope<{ default_theme: 'dark' | 'light' }>>('/site')).data
  }
  return { site, refreshSite }
}
