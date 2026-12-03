import { test, expect, type Page } from '@playwright/test'
import { navigate, openNavigation } from './helpers/navigation'

async function fitsScreen(page: Page) {
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0)
  // Tables retain their own horizontal scroll; ordinary form controls must fit.
  const overflowing = await page.locator('main input:visible, main select:visible, main textarea:visible').evaluateAll(elements => elements.filter(element => {
    const box = element.getBoundingClientRect()
    return !element.closest('.table-scroll') && (box.left < -1 || box.right > innerWidth + 1)
  }).map(element => element.outerHTML.slice(0, 120)))
  expect(overflowing).toEqual([])
}

test('Diseño responsive: menú accesible, catorce pantallas, formularios y cambios de orientación', async ({ page }) => {
  test.setTimeout(120000)
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  await page.setViewportSize({ width: 390, height: 844 })
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Una cuenta con un nombre largo para probar el diseño')
  await page.getByLabel('Correo electrónico').fill(`responsive-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await fitsScreen(page)
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard$/)

  await page.evaluate(async () => {
    const token = decodeURIComponent(document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))!.slice(11))
    const post = async (path: string, body: Record<string, unknown>) => {
      const response = await fetch(`http://localhost:8000/api/v1/${path}`, { method: 'POST', credentials: 'include', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token }, body: JSON.stringify(body) })
      if (!response.ok) throw new Error(`${path}: ${response.status} ${await response.text()}`)
      return (await response.json()).data
    }
    await post('measurements', { measured_on: '2026-01-15', weight_kg: 85, body_fat_percent: 20 })
    await post('measurements', { measured_on: '2026-01-16', weight_kg: 84, body_fat_percent: 19 })
    const food = await post('nutrition/foods', { name: 'Alimento con un nombre bastante largo para comprobar las tarjetas', energy_kcal: 150, protein_g: 10, carbohydrates_g: 20, fat_g: 3, fiber_g: 2 })
    const meal = await post('nutrition/meals', { name: 'Comida habitual con nombre largo' })
    await post(`nutrition/meals/${meal.id}/items`, { food_id: food.id, grams: 100 })
    await post('nutrition/intakes', { client_request_id: crypto.randomUUID(), source_type: 'food', food_id: food.id, grams: 100, consumed_at: new Date(Date.now() - 60000).toISOString(), meal_type: 'breakfast' })
    const exercise = await post('training/exercises', { name: 'Ejercicio con un nombre muy largo para comprobar la adaptación', primary_muscle_group: 'chest', equipment: 'barbell' })
    const plan = await post('training/plans', { name: 'Rutina con nombre largo' })
    const dayResult = await post(`training/plans/${plan.id}/days`, { name: 'Tren superior' })
    await post(`training/days/${dayResult.days[0].id}/exercises`, { exercise_id: exercise.id, target_sets: 3, target_reps_min: 8, target_reps_max: 12, target_load_kg: 30 })
  })
  await page.reload()
  await expect(page.getByTestId('trend-chart')).toBeVisible()

  const toggle = page.getByRole('button', { name: 'Abrir menú', exact: true })
  const drawer = page.getByRole('dialog', { name: 'Menú de navegación' })
  await expect(toggle).toHaveAttribute('aria-expanded', 'false')
  await expect(page.getByRole('navigation', { name: 'Navegación principal' })).toHaveCount(0)
  await toggle.click()
  await expect(drawer).toBeVisible()
  await expect(toggle).toHaveAttribute('aria-expanded', 'true')
  await expect(drawer.getByRole('button', { name: 'Cerrar menú' })).toBeFocused()
  expect(await page.evaluate(() => document.body.style.overflow)).toBe('hidden')
  // Native modal focus stays within the drawer in both keyboard directions.
  await page.keyboard.press('Shift+Tab')
  expect(await drawer.evaluate(element => element.contains(document.activeElement))).toBe(true)
  await page.keyboard.press('Tab')
  expect(await drawer.evaluate(element => element.contains(document.activeElement))).toBe(true)
  await page.screenshot({ path: test.info().outputPath('mobile-menu.png') })
  await page.keyboard.press('Escape')
  await expect(drawer).not.toBeVisible()
  await expect(toggle).toBeFocused()
  await expect.poll(() => page.evaluate(() => document.body.style.overflow)).toBe('')
  await openNavigation(page)
  await page.mouse.click(380, 200)
  await expect(drawer).not.toBeVisible()
  await openNavigation(page)
  await drawer.getByRole('button', { name: 'Cerrar menú' }).click()
  await expect(toggle).toBeFocused()

  const links = ['Resumen', 'Mi cuerpo', 'Objetivos', 'Informes', 'Rutinas', 'Entrenar', 'Progreso', 'Ejercicios', 'Diario', 'Alimentos', 'Comidas', 'Actividad', 'Importar', 'Ajustes']
  for (const size of [{ width: 320, height: 740 }, { width: 390, height: 844 }, { width: 768, height: 1024 }, { width: 1024, height: 768 }, { width: 1025, height: 768 }, { width: 1280, height: 800 }, { width: 1440, height: 900 }]) {
    await page.setViewportSize(size)
    for (const label of links) {
      await navigate(page, label)
      await expect(page.locator('main h1')).toBeVisible()
      await expect(page.locator('main .loading-state')).toHaveCount(0)
      await expect(page.getByRole('alert')).toHaveCount(0)
      await expect(drawer).not.toBeVisible()
      if (size.width <= 1024) await expect(page.locator('main')).toBeFocused()
      await fitsScreen(page)
    }
    await page.screenshot({ path: test.info().outputPath(`settings-${size.width}.png`), fullPage: true })
  }

  await page.setViewportSize({ width: 320, height: 740 })
  for (const [label, action] of [['Mi cuerpo', '+ Nueva medición'], ['Objetivos', '+ Nuevo objetivo'], ['Rutinas', '+ Nueva rutina'], ['Ejercicios', '+ Nuevo ejercicio'], ['Alimentos', '+ Nuevo alimento'], ['Comidas', '+ Nueva comida']] as const) {
    await navigate(page, label)
    await page.getByRole('button', { name: action, exact: true }).click()
    await fitsScreen(page)
  }
  await navigate(page, 'Rutinas')
  await page.getByRole('button', { name: '+ Añadir ejercicio', exact: true }).click()
  await expect(page.getByRole('dialog', { name: 'Añadir a Tren superior' })).toBeVisible()
  await fitsScreen(page)
  await page.getByRole('dialog').getByRole('button', { name: 'Cancelar', exact: true }).click()
  await navigate(page, 'Diario')
  await page.getByRole('button', { name: 'Gráfico', exact: true }).click()
  const graph = page.getByRole('dialog', { name: 'Calorías por comida' })
  await expect(graph).toBeVisible()
  expect(await graph.evaluate(element => element.scrollWidth <= element.clientWidth)).toBe(true)
  await page.getByRole('button', { name: 'Cerrar gráfico' }).click()

  // A short landscape viewport keeps the drawer links scrollable and reachable.
  await page.setViewportSize({ width: 844, height: 390 })
  const navigation = await openNavigation(page)
  await navigation.getByRole('link', { name: 'Ajustes', exact: true }).scrollIntoViewIfNeeded()
  await expect(navigation.getByRole('link', { name: 'Ajustes', exact: true })).toBeInViewport()
  await page.setViewportSize({ width: 1280, height: 800 })
  await expect(drawer).not.toBeVisible()
  await expect(toggle).not.toBeVisible()
  await expect(page.getByRole('navigation', { name: 'Navegación principal' })).toBeVisible()
  await expect.poll(() => page.evaluate(() => document.body.style.overflow)).toBe('')
  await page.setViewportSize({ width: 390, height: 844 })
  await expect(toggle).toHaveAttribute('aria-expanded', 'false')
  expect(errors).toEqual([])
})
