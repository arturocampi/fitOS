import { navigate, openNavigation } from './helpers/navigation'
import { test, expect, type Page } from '@playwright/test'

async function register(page: Page, prefix: string) {
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Auditoría Fase 2')
  await page.getByLabel('Correo electrónico').fill(`${prefix}-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard$/)
}

test('Auditoría integrada: navegación completa, concurrencia, datos reales y aislamiento entre dos cuentas', async ({ page, browser }) => {
  const external: string[] = []
  const errors: string[] = []
  page.on('request', request => { if (!request.url().startsWith('http://localhost:')) external.push(request.url()) })
  page.on('pageerror', error => errors.push(error.message))
  await register(page, 'audit-owner')
  // Fixtures created through the real, CSRF-protected API. No mocked responses.
  const fixture = await page.evaluate(async () => {
    const token = decodeURIComponent(document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))!.slice(11))
    const request = async (path: string, body: Record<string, unknown>, method = 'POST') => {
      const response = await fetch(`http://localhost:8000/api/v1/${path}`, { method, credentials: 'include', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token }, body: JSON.stringify(body) })
      const json = await response.json()
      return { status: response.status, data: json.data }
    }
    const food = (await request('nutrition/foods', { name: 'Alimento privado auditoría', energy_kcal: 150, protein_g: 10, carbohydrates_g: 20, fat_g: 3, fiber_g: 2 })).data
    const exercise = (await request('training/exercises', { name: 'Ejercicio privado auditoría', primary_muscle_group: 'chest', equipment: 'barbell' })).data
    const plan = (await request('training/plans', { name: 'Rutina privada auditoría' })).data
    const dayResults = await Promise.all([1, 2, 3].map(index => request(`training/plans/${plan.id}/days`, { name: `Día ${index}` })))
    const meal = (await request('nutrition/meals', { name: 'Comida privada auditoría' })).data
    const mealResults = await Promise.all([1, 2, 3].map(index => request(`nutrition/meals/${meal.id}/items`, { food_id: food.id, grams: index * 100 })))
    const session = (await request('training/sessions', { client_request_id: crypto.randomUUID() })).data
    const exerciseResults = await Promise.all([1, 2, 3].map(() => request(`training/sessions/${session.id}/exercises`, { exercise_id: exercise.id, client_request_id: crypto.randomUUID() })))
    const firstExercise = exerciseResults.find(result => result.status === 201)!.data.workout_exercises[0]
    const setResults = await Promise.all([1, 2, 3].map(() => request(`training/workout-exercises/${firstExercise.id}/sets`, { client_request_id: crypto.randomUUID(), set_type: 'working' })))
    const uuid = crypto.randomUUID()
    const intakeResults = await Promise.all([1, 2, 3, 4, 5].map(() => request('nutrition/intakes', { client_request_id: uuid, source_type: 'food', food_id: food.id, grams: 100, consumed_at: new Date(Date.now() - 60000).toISOString(), meal_type: 'breakfast' })))
    const targetResults = await Promise.all([1, 2].map(() => request('nutrition/targets', { starts_on: '2026-01-01', ends_on: '2026-12-31', energy_kcal: 2000 })))
    const info = await fetch('http://localhost:8000/api/v1/me', { credentials: 'include', headers: { Accept: 'application/json' } }).then(response => response.json())
    const today = new Intl.DateTimeFormat('sv-SE', { timeZone: info.data.profile.timezone }).format(new Date())
    const steps = (await request('activity/steps', { logged_on: today, steps: 8000 })).data
    return { food: food.id, meal: meal.id, plan: plan.id, session: session.id, steps: steps.id,
      statuses: [dayResults, mealResults, exerciseResults, setResults].map(rows => rows.map(row => row.status)),
      intakeStatuses: intakeResults.map(row => row.status), intakeIds: intakeResults.map(row => row.data.id), targetStatuses: targetResults.map(row => row.status).sort(),
    }
  })
  for (const statuses of fixture.statuses) expect(statuses).toEqual([201, 201, 201])
  expect(fixture.intakeStatuses.every(status => status === 200 || status === 201)).toBe(true)
  expect(new Set(fixture.intakeIds).size).toBe(1)
  expect(fixture.targetStatuses).toEqual([201, 422])

  const navigation = await openNavigation(page)
  const paths = await navigation.getByRole('link').evaluateAll(links => links.map(link => link.getAttribute('href')!))
  expect(paths).toHaveLength(14)
  for (const path of paths) {
    await openNavigation(page)
    await navigation.locator(`a[href="${path}"]`).click()
    await expect(page.locator('main h1')).toBeVisible()
    await expect(page).toHaveURL(new RegExp(`${path}$`))
    await expect(page.getByRole('navigation', { name: 'Ruta de navegación' }).locator('[aria-current="page"]')).toHaveCount(1)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
  }
  await navigate(page, 'Diario')
  await expect(page.getByText('Alimento privado auditoría', { exact: true })).toBeVisible()
  await page.screenshot({ path: test.info().outputPath('phase-two-diary.png'), fullPage: true })

  const other = await browser.newContext({ baseURL: 'http://localhost:3000', viewport: page.viewportSize() ?? undefined })
  try {
    const second = await other.newPage()
    await register(second, 'audit-other')
    const isolated = await second.evaluate(async (ids) => {
      const get = async (path: string) => {
        const response = await fetch(`http://localhost:8000/api/v1/${path}`, { credentials: 'include', headers: { Accept: 'application/json' } })
        const body = await response.json()
        return { status: response.status, count: Array.isArray(body.data) ? body.data.length : null }
      }
      const lists = await Promise.all(['training/plans', 'training/exercises', 'training/sessions', 'nutrition/foods', 'nutrition/meals', 'nutrition/intakes', 'activity/steps', 'activity/cardio', 'activity/sleep'].map(get))
      const details = await Promise.all([`training/plans/${ids.plan}`, `training/sessions/${ids.session}`, `nutrition/foods/${ids.food}`, `nutrition/meals/${ids.meal}`, `nutrition/intakes/${ids.intakeIds[0]}`, `activity/steps/${ids.steps}`].map(get))
      return { lists, details }
    }, fixture)
    for (const list of isolated.lists) expect(list).toEqual({ status: 200, count: 0 })
    for (const detail of isolated.details) expect(detail.status).toBe(403)
  } finally { await other.close() }
  expect(external).toEqual([])
  expect(errors).toEqual([])
})
