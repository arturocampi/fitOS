import { test, expect, type Page } from '@playwright/test'
import { navigate, selectSettingsSection } from './helpers/navigation'

async function register(page: Page, email: string) {
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Temas E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard$/)
}

test('Temas reales persistidos por cuenta, gráficos, formularios y aislamiento entre sesiones', async ({ page, browser }) => {
  test.setTimeout(120000)
  const email = `themes-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  await register(page, email)
  await expect(page.locator('html')).toHaveClass(/dark/)
  await page.evaluate(async () => {
    const token = decodeURIComponent(document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))!.slice(11))
    const post = async (path: string, body: Record<string, unknown>) => {
      const response = await fetch(`http://localhost:8000/api/v1/${path}`, { method: 'POST', credentials: 'include', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token }, body: JSON.stringify(body) })
      if (!response.ok) throw new Error(`${path}: ${response.status}`)
      return (await response.json()).data
    }
    await post('measurements', { measured_on: '2026-01-15', weight_kg: 80 })
    await post('measurements', { measured_on: '2026-01-16', weight_kg: 79.5 })
    const food = await post('nutrition/foods', { name: 'Comida para probar temas', energy_kcal: 200, protein_g: 15, carbohydrates_g: 20, fat_g: 6, fiber_g: 2 })
    await post('nutrition/intakes', { client_request_id: crypto.randomUUID(), source_type: 'food', food_id: food.id, grams: 100, consumed_at: new Date(Date.now() - 60000).toISOString(), meal_type: 'breakfast' })
  })
  await page.reload()
  await expect(page.getByTestId('trend-chart')).toBeVisible()
  await page.getByRole('button', { name: 'Cambiar a Claro esencial', exact: true }).click()
  await expect(page.locator('html')).toHaveClass(/light/)
  const storedTheme = () => page.evaluate(async () => (await fetch('http://localhost:8000/api/v1/me', { credentials: 'include', headers: { Accept: 'application/json' } }).then(response => response.json())).data.profile.theme)
  expect(await storedTheme()).toBe('light')
  expect(await page.locator('html').evaluate(element => getComputedStyle(element).backgroundColor)).toBe('rgb(243, 246, 250)')
  const addMeasurement = page.getByRole('link', { name: '+ Nueva medición', exact: true })
  expect(await addMeasurement.evaluate(element => getComputedStyle(element).backgroundColor)).toBe('rgb(3, 107, 145)')
  await page.screenshot({ path: test.info().outputPath('light-dashboard.png'), fullPage: true })
  for (const label of ['Mi cuerpo', 'Objetivos', 'Rutinas', 'Entrenar', 'Progreso', 'Ejercicios', 'Diario', 'Alimentos', 'Comidas', 'Actividad', 'Importar', 'Ajustes']) {
    await navigate(page, label)
    await expect(page.locator('main h1')).toBeVisible()
    await expect(page.locator('main .loading-state')).toHaveCount(0)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
  }
  await selectSettingsSection(page, 'Apariencia')
  await expect(page.getByRole('region', { name: 'Apariencia', exact: true })).toContainText('Claro esencial')
  await selectSettingsSection(page, 'Preferencias personales')
  await page.getByRole('button', { name: 'Confirmar cambios de perfil', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Perfil guardado')
  expect(await storedTheme()).toBe('light')
  await navigate(page, 'Mi cuerpo')
  await page.getByRole('button', { name: '+ Nueva medición', exact: true }).click()
  expect(await page.getByLabel('Peso (kg)', { exact: true }).evaluate(element => getComputedStyle(element).backgroundColor)).toBe('rgb(255, 255, 255)')
  await navigate(page, 'Diario')
  await page.getByRole('button', { name: 'Gráfico', exact: true }).click()
  await expect(page.getByTestId('nutrition-energy-chart')).toBeVisible()
  await page.screenshot({ path: test.info().outputPath('light-nutrition-chart.png'), fullPage: true })
  await page.getByRole('button', { name: 'Cerrar gráfico' }).click()
  await page.reload()
  await expect(page.locator('html')).toHaveClass(/light/)

  // A failed save must leave the current theme intact and show a usable error.
  await page.route('**/api/v1/me/profile', route => route.abort(), { times: 1 })
  await page.getByRole('button', { name: 'Cambiar a FitOS actual', exact: true }).click()
  await expect(page.getByRole('alert')).toBeVisible()
  await expect(page.locator('html')).toHaveClass(/light/)
  expect(await storedTheme()).toBe('light')
  await page.getByRole('button', { name: 'Cambiar a FitOS actual', exact: true }).click()
  await expect(page.locator('html')).toHaveClass(/dark/)
  await page.getByRole('button', { name: 'Cambiar a Claro esencial', exact: true }).click()
  await expect(page.locator('html')).toHaveClass(/light/)

  const other = await browser.newContext({ baseURL: 'http://localhost:3000', viewport: page.viewportSize() ?? undefined })
  try {
    const second = await other.newPage()
    await second.goto('/login')
    await second.getByLabel('Correo electrónico').fill(email)
    await second.getByLabel('Contraseña', { exact: true }).fill('Password12345')
    await second.getByRole('button', { name: 'Iniciar sesión', exact: true }).click()
    await expect(second).toHaveURL(/dashboard$/)
    await expect(second.locator('html')).toHaveClass(/light/)
    await second.getByRole('button', { name: 'Cerrar sesión', exact: true }).click()
    await expect(second).toHaveURL(/login$/)
    await register(second, `other-${email}`)
    await expect(second.locator('html')).toHaveClass(/dark/)
  } finally { await other.close() }
  expect(errors).toEqual([])
})
