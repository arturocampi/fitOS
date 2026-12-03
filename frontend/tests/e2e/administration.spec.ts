import { test, expect, type Page } from '@playwright/test'
import { navigate, openNavigation } from './helpers/navigation'

async function request(page: Page, path: string, method = 'GET', body?: Record<string, unknown>) {
  return page.evaluate(async ({ path, method, body }) => {
    const token = decodeURIComponent(document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11) ?? '')
    const response = await fetch(`http://localhost:8000/api/v1${path}`, { method, credentials: 'include', headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token } : {}) }, body: body ? JSON.stringify(body) : undefined })
    return { status: response.status, body: await response.json().catch(() => ({})) }
  }, { path, method, body })
}
async function login(page: Page, email: string, remember = false) {
  await page.goto('/login')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  if (remember) await page.getByLabel('Mantener la sesión iniciada').check()
  await page.getByRole('button', { name: 'Iniciar sesión', exact: true }).click()
  await expect(page).toHaveURL(/dashboard$/)
}

test('Portal de administración: permisos, revocación real de sesiones, temas y protección concurrente del último admin', async ({ page, browser }, info) => {
  test.skip(process.env.FITOS_ADMIN_E2E !== '1', 'Requiere la cuenta sintética preparada en el entorno audit mediante seed-administration-browser.php.')
  test.setTimeout(120000)
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  const adminEmail = `admin-${info.project.name}@example.test`
  const memberEmail = `member-${info.project.name}-${Date.now()}@example.test`
  const other = await browser.newContext({ baseURL: 'http://localhost:3000', viewport: page.viewportSize() ?? undefined })
  const visitor = await browser.newContext({ baseURL: 'http://localhost:3000' })
  try {
    const member = await other.newPage()
    await member.goto('/login')
    await member.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
    await member.getByLabel('Nombre', { exact: true }).fill('Cuenta administrada')
    await member.getByLabel('Correo electrónico').fill(memberEmail)
    await member.getByLabel('Contraseña', { exact: true }).fill('Password12345')
    await member.getByLabel('Confirmar contraseña').fill('Password12345')
    await member.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
    await expect(member).toHaveURL(/dashboard$/)
    const memberInfo = (await request(member, '/me')).body.data
    const created = await request(member, '/measurements', 'POST', { measured_on: '2026-01-15', weight_kg: 80 })
    expect(created.status).toBe(201)
    expect((await request(member, '/admin/users')).status).toBe(403)
    await openNavigation(member)
    await expect(member.getByRole('link', { name: 'Administración', exact: true })).toHaveCount(0)
    await member.goto('/admin')
    await expect(member).toHaveURL(/dashboard$/)
    await member.getByRole('button', { name: 'Cerrar sesión', exact: true }).click()
    await expect(member).toHaveURL(/login$/)
    await login(member, memberEmail, true)
    expect((await other.cookies()).some(cookie => cookie.name.startsWith('remember_web_'))).toBe(true)

    await login(page, adminEmail)
    await navigate(page, 'Administración')
    await expect(page.getByRole('heading', { name: 'Administración', exact: true })).toBeVisible()
    await expect(page.getByRole('region', { name: 'Resumen administrativo' })).toContainText('Administradores activos')
    expect((await request(page, `/measurements/${created.body.data.id}`)).status).toBe(403)
    await page.getByRole('button', { name: 'Usuarios', exact: true }).click()
    await page.getByLabel('Buscar usuarios').fill(memberEmail)
    await page.getByRole('button', { name: 'Buscar', exact: true }).click()
    const row = page.getByRole('row').filter({ hasText: memberEmail })
    await expect(row).toBeVisible()
    await row.getByRole('button', { name: 'Gestionar', exact: true }).click()
    const editor = page.getByRole('form', { name: 'Editar permisos de usuario' })
    await editor.getByLabel('Cuenta activa').uncheck()
    page.once('dialog', dialog => dialog.accept())
    await editor.getByRole('button', { name: 'Guardar permisos', exact: true }).click()
    await expect(row.getByText('Desactivada', { exact: true })).toBeVisible()
    await member.reload()
    await expect(member).toHaveURL(/login$/)

    await row.getByRole('button', { name: 'Gestionar', exact: true }).click()
    await editor.getByLabel('Cuenta activa').check()
    page.once('dialog', dialog => dialog.accept())
    await editor.getByRole('button', { name: 'Guardar permisos', exact: true }).click()
    await expect(row.getByText('Activa', { exact: true })).toBeVisible()
    // The old remember cookie cannot reopen the account after reactivation.
    await member.goto('/dashboard')
    await expect(member).toHaveURL(/login$/)
    await login(member, memberEmail)
    expect((await request(member, '/measurements')).body.data.some((item: { id: number }) => item.id === created.body.data.id)).toBe(true)

    await page.getByRole('button', { name: 'Apariencia', exact: true }).click()
    await page.getByLabel('Tema predeterminado', { exact: true }).selectOption('light')
    await page.getByRole('button', { name: 'Guardar tema del sitio', exact: true }).click()
    await expect(page.getByRole('status')).toContainText('Tema predeterminado guardado')
    await expect(page.locator('html')).toHaveClass(/dark/)
    await member.reload()
    await expect(member.locator('html')).toHaveClass(/light/)
    const anonymous = await visitor.newPage()
    await anonymous.goto('/login')
    await expect(anonymous.locator('html')).toHaveClass(/light/)
    expect((await request(anonymous, '/site')).body).toEqual({ data: { default_theme: 'light' } })

    await page.getByRole('button', { name: 'Registro de acciones', exact: true }).click()
    const history = page.getByRole('region', { name: 'Histórico administrativo' })
    await expect(history).toContainText('Cambio de permisos o estado')
    await expect(history).toContainText('Cambio de tema del sitio')
    await expect(history).toContainText('Consola local')
    await page.screenshot({ path: info.outputPath('admin-audit.png'), fullPage: true })

    await page.getByRole('button', { name: 'Usuarios', exact: true }).click()
    await row.getByRole('button', { name: 'Gestionar', exact: true }).click()
    await editor.getByLabel('Rol de la cuenta').selectOption('admin')
    page.once('dialog', dialog => dialog.accept())
    await editor.getByRole('button', { name: 'Guardar permisos', exact: true }).click()
    await expect(row.getByRole('cell', { name: 'Administrador', exact: true })).toBeVisible()
    expect((await request(page, `/admin/users/${memberInfo.id}`, 'PATCH', { is_active: false, expected_version: 0 })).status).toBe(409)
    await page.getByRole('button', { name: 'Cambiar a Claro esencial', exact: true }).click()
    await expect(page.locator('html')).toHaveClass(/light/)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    await page.screenshot({ path: info.outputPath('admin-users-light.png'), fullPage: true })

    // Restore the default before testing simultaneous requests from the same admin.
    await page.getByRole('button', { name: 'Apariencia', exact: true }).click()
    await page.getByLabel('Tema predeterminado', { exact: true }).selectOption('dark')
    await page.getByRole('button', { name: 'Guardar tema del sitio', exact: true }).click()
    await expect(page.getByRole('status')).toContainText('Tema predeterminado guardado')
    const accounts = (await request(page, '/admin/users?role=admin&status=active')).body.data
    expect(accounts).toHaveLength(2)
    const changes = await Promise.all(accounts.map((account: { id: number; admin_version: number }) => request(page, `/admin/users/${account.id}`, 'PATCH', { role: 'user', expected_version: account.admin_version })))
    expect(changes.filter(result => result.status === 200)).toHaveLength(1)
    expect(changes.filter(result => [403, 422].includes(result.status))).toHaveLength(1)
    const current = (await request(page, '/me')).body.data
    const remaining = current.role === 'admin' ? page : member
    expect((await request(remaining, '/admin/summary')).body.data.active_admins).toBe(1)
    const last = (await request(remaining, '/admin/users?role=admin&status=active')).body.data[0]
    expect((await request(remaining, `/admin/users/${last.id}`, 'PATCH', { is_active: false, expected_version: last.admin_version })).status).toBe(422)
    expect(errors).toEqual([])
  } finally { await other.close(); await visitor.close() }
})
