export default defineNuxtPlugin(async () => {
  const { user } = useAuth()
  const colorMode = useColorMode()
  const appConfig = useAppConfig()
  const { site, refreshSite } = useSiteSettings()
  watch(() => user.value?.profile.theme, theme => {
    if (theme) colorMode.preference = theme
  }, { immediate: true, flush: 'sync' })
  watch(() => colorMode.value, mode => {
    appConfig.ui.primary = mode === 'light' ? 'lightbrand' : 'brand'
  }, { immediate: true, flush: 'sync' })
  try {
    await refreshSite()
    if (!user.value) colorMode.preference = site.value.default_theme
  } catch {
    // Keep the cached appearance if the API is temporarily unavailable.
  }
})
