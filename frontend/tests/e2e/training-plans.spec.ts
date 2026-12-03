import { navigate } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Crea una rutina con prescripción por ejercicio', async ({ page }) => {
  const email = `routine-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Rutinas E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()

  await navigate(page, 'Ejercicios')
  await page.getByRole('button', { name: '+ Nuevo ejercicio' }).click()
  const exerciseForm = page.locator('form.form-panel')
  await exerciseForm.getByLabel('Nombre', { exact: true }).fill('Sentadilla E2E')
  await exerciseForm.getByText('Cuádriceps', { exact: true }).click()
  await exerciseForm.getByText('Barra', { exact: true }).click()
  await exerciseForm.getByRole('button', { name: 'Guardar ejercicio' }).click()

  await navigate(page, 'Rutinas')
  await expect(page.getByRole('heading', { name: 'Mis rutinas' })).toBeVisible()
  await page.getByRole('button', { name: '+ Nueva rutina' }).click()
  const planForm = page.locator('form.form-panel')
  await planForm.getByLabel('Nombre').fill('Fuerza E2E')
  await planForm.getByLabel('Estado').selectOption('active')
  await planForm.getByRole('button', { name: 'Guardar rutina' }).click()

  await page.getByLabel('Nuevo día').fill('Pierna')
  await page.getByRole('button', { name: 'Añadir día' }).click()
  await page.getByRole('button', { name: '+ Añadir ejercicio' }).click()
  const dialog = page.getByRole('dialog')
  await dialog.getByLabel('Series').fill('4')
  await dialog.getByLabel('Repeticiones mínimas').fill('6')
  await dialog.getByLabel('Repeticiones máximas').fill('8')
  await dialog.getByLabel(/Carga objetivo/).fill('80')
  await dialog.getByLabel('Esfuerzo (opcional)').selectOption('rir')
  await dialog.getByLabel('Valor de esfuerzo').fill('2')
  await dialog.getByRole('button', { name: 'Guardar en la rutina' }).click()

  await expect(page.getByText('Sentadilla E2E')).toBeVisible()
  await expect(page.getByText('4 × 6–8')).toBeVisible()
  await expect(page.getByText('80 kg')).toBeVisible()
  await page.reload()
  await expect(page.getByText('Sentadilla E2E')).toBeVisible()
  await expect(page.getByText('4 × 6–8')).toBeVisible()
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
})
