<script setup lang="ts">
import { breadcrumbs } from '~/services/navigation'
const { user, logout } = useAuth()
const { error, run } = useTask()
const { toggleTheme } = useTheme()
const route = useRoute()
const trail = computed(() => breadcrumbs(route.path))
const drawer = ref<HTMLDialogElement>()
const menuOpen = ref(false)
let previousOverflow = ''
let narrowScreen: MediaQueryList | undefined

function openMenu() {
  if (!drawer.value || menuOpen.value || !narrowScreen?.matches) return
  previousOverflow = document.body.style.overflow
  document.body.style.overflow = 'hidden'
  drawer.value.showModal()
  menuOpen.value = true
}
function closeMenu() {
  drawer.value?.close()
  if (menuOpen.value) document.body.style.overflow = previousOverflow
  menuOpen.value = false
}
async function navigate() {
  closeMenu()
  await nextTick()
  document.getElementById('main')?.focus({ preventScroll: true })
}
function closeOnBackdrop(event: MouseEvent) {
  if (event.target !== drawer.value) return
  const rect = drawer.value!.getBoundingClientRect()
  if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) closeMenu()
}
function screenChanged() {
  if (!narrowScreen?.matches && menuOpen.value) {
    closeMenu()
    document.getElementById('main')?.focus({ preventScroll: true })
  }
}
watch(() => route.fullPath, () => { if (menuOpen.value) void navigate() })
watch(user, () => { if (!user.value) closeMenu() })
onMounted(() => {
  narrowScreen = window.matchMedia('(max-width: 1024px)')
  narrowScreen.addEventListener('change', screenChanged)
})
onBeforeUnmount(() => {
  closeMenu()
  narrowScreen?.removeEventListener('change', screenChanged)
})
</script>
<template>
  <a class="skip-link" href="#main">Saltar al contenido</a>
  <div v-if="user" class="app-shell">
    <aside class="sidebar">
      <AppNavigation />
    </aside>
    <dialog id="mobile-navigation" ref="drawer" class="mobile-nav-drawer" aria-label="Menú de navegación" @cancel.prevent="closeMenu" @close="closeMenu" @click="closeOnBackdrop">
      <AppNavigation dismissible @close="closeMenu" @navigate="navigate" />
    </dialog>
    <div class="main-shell">
      <header class="topbar">
        <div class="topbar-location">
          <button type="button" class="menu-toggle nav-icon-button" aria-label="Abrir menú" aria-controls="mobile-navigation" :aria-expanded="menuOpen" @click="openMenu">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
            <span>Menú</span>
          </button>
        <nav class="breadcrumbs" aria-label="Ruta de navegación"><ol><li v-for="(crumb, index) in trail" :key="index"><span v-if="index" class="slash" aria-hidden="true">/</span><NuxtLink v-if="crumb.to && index < trail.length - 1" :to="crumb.to" aria-current-value="false">{{ crumb.label }}</NuxtLink><span v-else :aria-current="index === trail.length - 1 ? 'page' : undefined">{{ crumb.label }}</span></li></ol></nav>
        </div>
        <div class="row topbar-account">
          <ThemeToggle @toggle="run(toggleTheme)" />
          <span class="user-name">{{ user.name }}</span
          ><button class="text-button" @click="run(logout)">
            Cerrar sesión
          </button>
        </div>
      </header>
      <main id="main" tabindex="-1">
        <ErrorNotice :error="error" /><slot />
      </main>
      <footer>
        FitOS · Registro personal
        <span>La bioimpedancia ofrece estimaciones, no diagnósticos.</span>
      </footer>
    </div>
  </div>
  <main v-else id="main" class="auth-shell"><slot /></main>
</template>
