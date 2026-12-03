<script setup lang="ts">
import type { AdminAuditEntry, AdminSummary, AdminUser, Envelope, Page, SiteSettings } from '~/types/api'
import { formatNumber } from '~/services/measurements'
const api = useApi()
const { user, refresh } = useAuth()
const { refreshSite } = useSiteSettings()
const { dateTime } = useDates()
const { busy, error, run } = useTask()
const tab = ref<'summary' | 'users' | 'appearance' | 'audit'>('summary')
const tabs = [{ id: 'summary', label: 'Resumen' }, { id: 'users', label: 'Usuarios' }, { id: 'appearance', label: 'Apariencia' }, { id: 'audit', label: 'Registro de acciones' }] as const
const summary = ref<AdminSummary>()
const users = ref<Page<AdminUser>>()
const audit = ref<Page<AdminAuditEntry>>()
const settings = ref<SiteSettings>()
const selectedTheme = ref('dark')
const filters = reactive({ search: '', role: '', status: '' })
const userPage = ref(1)
const auditPage = ref(1)
const actionFilter = ref('')
const editing = ref<AdminUser>()
const editPanel = ref<HTMLElement>()
const success = ref('')
const roleName = (value: string) => value === 'admin' ? 'Administrador' : 'Usuario'
const themeName = (value: string) => value === 'light' ? 'Claro esencial' : 'FitOS actual'
const actionNames = { 'user.updated': 'Cambio de permisos o estado', 'user.promoted': 'Alta de administrador desde consola', 'site.theme_updated': 'Cambio de tema del sitio' }
const storage = computed(() => `${formatNumber((summary.value?.storage_bytes ?? 0) / 1024 ** 2)} MiB`)
const lastAdmin = computed(() => {
  const original = users.value?.data.find(item => item.id === editing.value?.id)
  return original?.role === 'admin' && original.is_active && summary.value?.active_admins === 1
})
const changed = computed(() => {
  const original = users.value?.data.find(item => item.id === editing.value?.id)
  return original && editing.value && (original.role !== editing.value.role || original.is_active !== editing.value.is_active)
})
function changeText(field: string, value: string | boolean) {
  return field === 'role' ? roleName(String(value)) : field === 'is_active' ? (value ? 'Activa' : 'Desactivada') : themeName(String(value))
}
const fieldNames: Record<string, string> = { role: 'Rol', is_active: 'Estado', default_theme: 'Tema' }
async function loadPanel() {
  summary.value = (await api.request<Envelope<AdminSummary>>('/admin/summary')).data
  if (tab.value === 'users') {
    const query = new URLSearchParams({ ...filters, page: String(userPage.value) })
    users.value = await api.request<Page<AdminUser>>(`/admin/users?${query}`)
  }
  if (tab.value === 'appearance') {
    settings.value = (await api.request<Envelope<SiteSettings>>('/admin/settings')).data
    selectedTheme.value = settings.value.default_theme
  }
  if (tab.value === 'audit') audit.value = await api.request<Page<AdminAuditEntry>>(`/admin/audit?${new URLSearchParams({ page: String(auditPage.value), action: actionFilter.value })}`)
}
function selectTab(value: typeof tab.value) {
  tab.value = value
  editing.value = undefined
  success.value = ''
  void run(loadPanel)
}
async function openUser(target: AdminUser) {
  editing.value = { ...target }
  success.value = ''
  await nextTick()
  editPanel.value?.focus({ preventScroll: true })
  editPanel.value?.scrollIntoView({ block: 'start', behavior: 'smooth' })
}
async function saveUser() {
  if (!editing.value || !changed.value) return
  const target = { ...editing.value }
  if (!window.confirm(`¿Confirmas los cambios de permisos o estado de ${target.name} (${target.email})?${!target.is_active ? ' Se cerrarán sus sesiones y se bloqueará el acceso.' : ''}`)) return
  await run(async () => {
    await api.request(`/admin/users/${target.id}`, 'PATCH', { role: target.role, is_active: target.is_active, expected_version: target.admin_version })
    editing.value = undefined
    if (target.id === user.value?.id) {
      await refresh()
      if (user.value?.role !== 'admin') { await navigateTo('/dashboard'); return }
    }
    await loadPanel()
    success.value = 'Permisos y estado guardados.'
  })
}
async function saveSite() {
  if (!settings.value || selectedTheme.value === settings.value.default_theme) return
  await run(async () => {
    settings.value = (await api.request<Envelope<SiteSettings>>('/admin/settings', 'PATCH', { default_theme: selectedTheme.value, expected_version: settings.value!.version })).data
    await refreshSite()
    await refresh()
    success.value = 'Tema predeterminado guardado. Las preferencias personales se mantienen.'
  })
}
function reloadUsers(resetPage = false) {
  if (resetPage) userPage.value = 1
  editing.value = undefined
  void run(loadPanel)
}
onMounted(() => run(loadPanel))
</script>

<template>
  <div class="admin-page">
    <div class="page-heading"><div><p class="eyebrow">GESTIÓN DEL SITIO</p><h1>Administración</h1><p class="muted">Cuentas, apariencia general y registro de cambios.</p></div><span class="badge">Administrador</span></div>
    <div class="range-tabs admin-sections" role="group" aria-label="Secciones de administración"><button v-for="item in tabs" :key="item.id" :aria-pressed="tab === item.id" :disabled="busy" @click="selectTab(item.id)">{{ item.label }}</button></div>
    <ErrorNotice :error="error" />
    <p v-if="success" class="success-notice" role="status">{{ success }}</p>
    <LoadingState v-if="busy && !summary" />
    <template v-if="summary">
      <section v-if="tab === 'summary'" aria-label="Resumen administrativo">
        <div class="metrics-grid">
          <article class="metric-card"><p>Cuentas registradas</p><strong class="metric-value">{{ summary.users }}</strong></article>
          <article class="metric-card"><p>Cuentas activas</p><strong class="metric-value">{{ summary.active_users }}</strong></article>
          <article class="metric-card"><p>Administradores activos</p><strong class="metric-value">{{ summary.active_admins }}</strong></article>
          <article class="metric-card"><p>Espacio de documentos</p><strong class="metric-value admin-storage">{{ storage }}</strong><p class="small muted">{{ summary.documents }} documentos</p></article>
        </div>
        <div class="panel"><h2>Gestión de la plataforma</h2><p class="muted">Desde aquí puedes gestionar el acceso y la configuración general. Las mediciones, comidas, entrenamientos e informes mantienen sus permisos privados por cuenta.</p></div>
      </section>
      <section v-if="tab === 'users'" aria-label="Gestión de usuarios">
        <form class="filters" @submit.prevent="reloadUsers(true)">
          <label>Buscar usuarios<input v-model="filters.search" type="search" maxlength="100" placeholder="Nombre o correo" /></label>
          <label>Rol<select v-model="filters.role"><option value="">Todos</option><option value="user">Usuario</option><option value="admin">Administrador</option></select></label>
          <label>Estado<select v-model="filters.status"><option value="">Todos</option><option value="active">Activa</option><option value="inactive">Desactivada</option></select></label>
          <UButton type="submit" :disabled="busy">Buscar</UButton><UButton color="gray" :disabled="busy" @click="reloadUsers()">Recargar lista</UButton>
        </form>
        <form v-if="editing" ref="editPanel" class="panel admin-edit" tabindex="-1" aria-label="Editar permisos de usuario" @submit.prevent="saveUser">
          <h2>Gestionar {{ editing.name }}</h2><p class="muted admin-email">{{ editing.email }}</p>
          <div class="form-grid"><label>Rol de la cuenta<select v-model="editing.role" :disabled="busy"><option value="user">Usuario</option><option value="admin">Administrador</option></select></label><label class="checkbox-label"><input v-model="editing.is_active" type="checkbox" :disabled="busy" />Cuenta activa</label></div>
          <p v-if="lastAdmin" class="small muted">Debe quedar al menos un administrador activo.</p>
          <p v-if="!editing.is_active" class="small muted">Al desactivarla se cerrarán sus sesiones y se bloquearán los nuevos accesos. Sus registros se conservarán.</p>
          <div class="row"><UButton type="submit" :disabled="!changed || busy">Guardar permisos</UButton><UButton color="gray" :disabled="busy" @click="editing = undefined">Cancelar</UButton></div>
        </form>
        <div v-if="users" class="panel">
          <h2>Usuarios</h2>
          <div class="table-scroll bounded-table-scroll admin-user-table" tabindex="0" role="region" aria-label="Listado de usuarios">
            <table><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Registro</th><th>Acciones</th></tr></thead><tbody><tr v-for="account in users.data" :key="account.id"><td>{{ account.name }} <span v-if="account.id === user?.id" class="badge">Tu cuenta</span></td><td>{{ account.email }}</td><td>{{ roleName(account.role) }}</td><td><span class="badge" :class="{ 'admin-inactive': !account.is_active }">{{ account.is_active ? 'Activa' : 'Desactivada' }}</span></td><td>{{ dateTime(account.created_at) }}</td><td><button class="text-button" :disabled="busy" @click="openUser(account)">Gestionar</button></td></tr></tbody></table>
          </div>
          <p v-if="!users.data.length" class="muted">No hay cuentas con estos filtros.</p>
          <PaginationControls :page="users.meta.current_page" :last="users.meta.last_page" :total="users.meta.total" @change="userPage = $event; reloadUsers()" />
        </div>
      </section>
      <section v-if="tab === 'appearance' && settings" class="panel settings-panel" aria-label="Apariencia del sitio">
        <h2>Tema predeterminado del sitio</h2><p class="muted">Se aplica a la pantalla de acceso y a las cuentas que siguen el tema del sitio. Cada usuario puede elegir su propio tema.</p>
        <form @submit.prevent="saveSite"><label>Tema predeterminado<select v-model="selectedTheme" aria-label="Tema predeterminado" :disabled="busy"><option value="dark">FitOS actual · Oscuro</option><option value="light">Claro esencial · Claro</option></select></label><UButton type="submit" :disabled="busy || selectedTheme === settings.default_theme">Guardar tema del sitio</UButton></form>
        <p class="small muted admin-note">Las elecciones personales existentes se conservan al cambiar esta configuración.</p>
      </section>
      <section v-if="tab === 'audit'" aria-label="Registro de acciones administrativas">
        <form class="filters" @submit.prevent="auditPage = 1; run(loadPanel)"><label>Tipo de acción<select v-model="actionFilter"><option value="">Todas</option><option v-for="(label, action) in actionNames" :key="action" :value="action">{{ label }}</option></select></label><UButton type="submit" :disabled="busy">Filtrar</UButton></form>
        <div v-if="audit" class="panel"><h2>Registro de acciones</h2><div class="table-scroll bounded-table-scroll" tabindex="0" role="region" aria-label="Histórico administrativo"><table><thead><tr><th>Fecha</th><th>Realizado por</th><th>Acción</th><th>Destino</th><th>Cambios</th></tr></thead><tbody><tr v-for="entry in audit.data" :key="entry.id"><td>{{ dateTime(entry.created_at) }}</td><td>{{ entry.actor_name }}</td><td>{{ actionNames[entry.action] }}</td><td>{{ entry.target_name }}</td><td class="admin-changes"><p v-for="(change, field) in entry.changes" :key="field">{{ fieldNames[field] ?? field }}: {{ changeText(field, change.from) }} → {{ changeText(field, change.to) }}</p></td></tr></tbody></table></div><p v-if="!audit.data.length" class="muted">Todavía no hay acciones con este filtro.</p><PaginationControls :page="audit.meta.current_page" :last="audit.meta.last_page" :total="audit.meta.total" @change="auditPage = $event; run(loadPanel)" /></div>
      </section>
    </template>
  </div>
</template>
