export default defineNuxtRouteMiddleware(async (to) => {
  if (to.path === '/login') return
  const { user, refresh } = useAuth()
  if (!user.value || to.path === '/admin') {
    try {
      await refresh()
    } catch {
      return navigateTo('/login')
    }
  }
  if (to.path === '/admin' && user.value?.role !== 'admin') return navigateTo('/dashboard')
})
