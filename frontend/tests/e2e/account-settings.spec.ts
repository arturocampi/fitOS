import { test, expect, type BrowserContext, type Page } from '@playwright/test'
import { navigate, selectSettingsSection } from './helpers/navigation'

const originalPassword = 'Password12345'
const newPassword = 'ChangedPassword67890'

async function register(page: Page, email: string) {
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Cuenta de prueba')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill(originalPassword)
  await page.getByLabel('Confirmar contraseña').fill(originalPassword)
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard$/)
}

async function login(page: Page, email: string, password = originalPassword, remember = false) {
  await page.goto('/login')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill(password)
  await page.getByLabel('Mantener la sesión iniciada').setChecked(remember)
  await page.getByRole('button', { name: 'Iniciar sesión', exact: true }).click()
}

async function api(page: Page, path: string, body?: Record<string, unknown>, csrf = true) {
  return page.evaluate(async ({ path, body, csrf }) => {
    const token = decodeURIComponent(document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))?.slice(11) ?? '')
    const response = await fetch(`http://localhost:8000/api/v1${path}`, {
      method: body ? 'PATCH' : 'GET', credentials: 'include',
      headers: { Accept: 'application/json', ...(body ? { 'Content-Type': 'application/json' } : {}), ...(body && csrf ? { 'X-XSRF-TOKEN': token } : {}) },
      body: body ? JSON.stringify(body) : undefined,
    })
    return { status: response.status, json: await response.json() }
  }, { path, body, csrf })
}

test('Cuenta y contraseña: edición real, sesión actual, recuerdo y revocación de otros dispositivos', async ({ page, browser }) => {
  test.setTimeout(120000)
  const suffix = `${Date.now()}-${Math.random().toString(16).slice(2)}`
  const email = `account-${suffix}@example.test`
  const changedEmail = `changed-${suffix}@example.test`
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  await register(page, email)
  await page.getByRole('button', { name: 'Cerrar sesión', exact: true }).click()
  await expect(page).toHaveURL(/login$/)
  await login(page, email, originalPassword, true)
  await expect(page).toHaveURL(/dashboard$/)
  const before = (await api(page, '/me')).json.data
  const recallerBefore = (await page.context().cookies()).find(cookie => cookie.name.startsWith('remember_'))!
  expect(recallerBefore).toBeTruthy()

  await navigate(page, 'Ajustes')
  const account = page.getByRole('form', { name: 'Cuenta', exact: true })
  const security = page.getByRole('form', { name: 'Seguridad', exact: true })
  await expect(account.getByLabel('Correo electrónico')).toHaveValue(email)
  await account.getByLabel('Nombre', { exact: true }).fill('Nombre editado')
  await account.getByRole('button', { name: 'Guardar datos de cuenta' }).click()
  await expect(account.getByRole('status')).toContainText('Datos de cuenta guardados')
  expect((await api(page, '/me')).json.data.name).toBe('Nombre editado')
  for (const path of ['/me/account', '/me/password']) {
    expect((await api(page, path, { name: 'No guardar' }, false)).status).toBe(419)
  }

  await account.getByLabel('Correo electrónico').fill(changedEmail.toUpperCase())
  const currentForEmail = account.getByLabel('Contraseña actual para cambiar el correo')
  await currentForEmail.fill('WrongPassword123')
  await account.getByLabel('Mostrar contraseña', { exact: true }).check()
  await expect(currentForEmail).toHaveAttribute('type', 'text')
  await account.getByRole('button', { name: 'Guardar datos de cuenta' }).click()
  await expect(account.getByRole('alert')).toContainText('La contraseña actual no es correcta')
  await expect(currentForEmail).toHaveValue('')
  expect((await api(page, '/me')).json.data.email).toBe(email)
  await currentForEmail.fill(originalPassword)
  await account.getByRole('button', { name: 'Guardar datos de cuenta' }).click()
  await expect(account.getByRole('status')).toBeVisible()
  await expect(account.getByLabel('Correo electrónico')).toHaveValue(changedEmail)
  await expect(currentForEmail).toHaveCount(0)
  const other = await browser.newContext({ baseURL: 'http://localhost:3000', viewport: page.viewportSize() ?? undefined })
  const contexts: BrowserContext[] = [other]
  try {
    const second = await other.newPage()
    await login(second, email)
    await expect(second.getByRole('alert')).toContainText('Credenciales incorrectas')
    await login(second, changedEmail, originalPassword, true)
    await expect(second).toHaveURL(/dashboard$/)
    const oldCookies = await other.cookies()

    await selectSettingsSection(page, 'Seguridad')
    await security.getByLabel('Contraseña actual', { exact: true }).fill('WrongPassword123')
    await security.getByLabel('Nueva contraseña', { exact: true }).fill(newPassword)
    await security.getByLabel('Confirmar nueva contraseña', { exact: true }).fill(newPassword)
    await security.getByLabel('Mostrar contraseñas', { exact: true }).check()
    await expect(security.getByLabel('Nueva contraseña', { exact: true })).toHaveAttribute('type', 'text')
    await security.getByRole('button', { name: 'Cambiar contraseña', exact: true }).click()
    await expect(security.getByRole('alert')).toContainText('La contraseña actual no es correcta')
    for (const field of ['Contraseña actual', 'Nueva contraseña', 'Confirmar nueva contraseña']) {
      await expect(security.getByLabel(field, { exact: true })).toHaveValue('')
      await expect(security.getByLabel(field, { exact: true })).toHaveAttribute('type', 'password')
    }
    await security.getByLabel('Contraseña actual', { exact: true }).fill(originalPassword)
    await security.getByLabel('Nueva contraseña', { exact: true }).fill(newPassword)
    await security.getByLabel('Confirmar nueva contraseña', { exact: true }).fill(newPassword)
    await security.getByRole('button', { name: 'Cambiar contraseña', exact: true }).click()
    await expect(security.getByRole('status')).toContainText('Contraseña actualizada')
    const after = await api(page, '/me')
    expect(after.status).toBe(200)
    expect(after.json.data.profile).toEqual(before.profile)
    expect(after.json.data.role).toBe(before.role)
    const recallerAfter = (await page.context().cookies()).find(cookie => cookie.name.startsWith('remember_'))!
    expect(recallerAfter.value).not.toBe(recallerBefore.value)
    expect(recallerAfter.expires).toBeGreaterThan(Date.now() / 1000)
    expect((await api(second, '/me')).status).toBe(401)

    // Replaying the previous remember cookie alone must not restore access.
    const replay = await browser.newContext({ baseURL: 'http://localhost:3000' })
    contexts.push(replay)
    await replay.addCookies(oldCookies.filter(cookie => cookie.name.startsWith('remember_')))
    const replayPage = await replay.newPage()
    await replayPage.goto('/login')
    expect((await api(replayPage, '/me')).status).toBe(401)

    // This device's new recaller must work even without its session cookie.
    const restored = await browser.newContext({ baseURL: 'http://localhost:3000' })
    contexts.push(restored)
    await restored.addCookies([recallerAfter])
    const restoredPage = await restored.newPage()
    await restoredPage.goto('/dashboard')
    await expect(restoredPage).toHaveURL(/dashboard$/)
    expect((await api(restoredPage, '/me')).json.data.email).toBe(changedEmail)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    await page.screenshot({ path: test.info().outputPath('account-settings.png'), fullPage: true })
    await page.reload()
    await selectSettingsSection(page, 'Cuenta')
    await expect(page.getByRole('form', { name: 'Cuenta', exact: true }).getByLabel('Correo electrónico')).toHaveValue(changedEmail)
    await page.getByRole('button', { name: 'Cerrar sesión', exact: true }).click()
    await expect(page).toHaveURL(/login$/)
    await login(page, changedEmail, originalPassword)
    await expect(page.getByRole('alert')).toContainText('Credenciales incorrectas')
    await login(page, changedEmail, newPassword)
    await expect(page).toHaveURL(/dashboard$/)
  } finally { await Promise.all(contexts.map(context => context.close())) }
  expect(errors).toEqual([])
})

test('Cambios simultáneos de correo y contraseña no sobrescriben credenciales ni crean cuentas duplicadas', async ({ page, browser }) => {
  test.setTimeout(120000)
  const suffix = `${Date.now()}-${Math.random().toString(16).slice(2)}`
  const email = `race-owner-${suffix}@example.test`
  const targetEmail = `race-target-${suffix}@example.test`
  const contexts: BrowserContext[] = []
  await register(page, email)
  try {
    const peer = await browser.newContext({ baseURL: 'http://localhost:3000' })
    contexts.push(peer)
    const peerPage = await peer.newPage()
    await register(peerPage, `race-other-${suffix}@example.test`)
    const claimed = await Promise.all([page, peerPage].map(p => api(p, '/me/account', { email: targetEmail, current_password: originalPassword })))
    expect(claimed.map(result => result.status).sort()).toEqual([200, 422])
    const winner = claimed[0].status === 200 ? page : peerPage
    const loser = claimed[0].status === 422 ? page : peerPage
    const loserBefore = (await api(loser, '/me')).json.data
    expect(loserBefore.email).not.toBe(targetEmail)
    const denied = await api(loser, '/me/account', { name: 'No guardar', role: 'admin', user_id: (await api(winner, '/me')).json.data.id })
    expect(denied.status).toBe(422)
    expect((await api(loser, '/me')).json.data).toEqual(loserBefore)

    const another = await browser.newContext({ baseURL: 'http://localhost:3000' })
    contexts.push(another)
    const anotherPage = await another.newPage()
    await login(anotherPage, targetEmail)
    await expect(anotherPage).toHaveURL(/dashboard$/)
    const changed = await Promise.all([winner, anotherPage].map((p, index) => api(p, '/me/password', { current_password: originalPassword, password: `CompetingPassword${index}123`, password_confirmation: `CompetingPassword${index}123` })))
    expect(changed.filter(result => result.status === 200)).toHaveLength(1)
    // A session revoked before CSRF middleware runs can also return 419.
    expect([401, 419, 422]).toContain(changed.find(result => result.status !== 200)?.status)
    const successful = changed[0].status === 200 ? winner : anotherPage
    const rejected = changed[0].status === 200 ? anotherPage : winner
    expect((await api(successful, '/me')).status).toBe(200)
    expect((await api(rejected, '/me')).status).toBe(401)
    expect((await api(loser, '/me')).json.data).toEqual(loserBefore)
  } finally { await Promise.all(contexts.map(context => context.close())) }
})
