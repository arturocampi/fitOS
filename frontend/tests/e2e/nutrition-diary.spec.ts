import { navigate } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Diario nutricional conserva snapshots y compara objetivos sin recomendaciones', async ({ page }) => {
  const email = `diary-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`

  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Diario E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()

  await navigate(page, 'Alimentos')
  await page.getByRole('button', { name: '+ Nuevo alimento', exact: true }).click()
  const foodForm = page.locator('form.food-form')
  await foodForm.getByLabel('Nombre', { exact: true }).fill('Arroz snapshot E2E')
  await foodForm.getByLabel('Energía (kcal)').fill('250')
  await foodForm.getByLabel('Proteína (g)').fill('10')
  await foodForm.getByLabel('Carbohidratos (g)').fill('40')
  await foodForm.getByLabel('Grasa (g)').fill('5')
  await foodForm.getByLabel('Fibra (g)').fill('3')
  await foodForm.getByRole('button', { name: 'Guardar alimento' }).click()

  await navigate(page, 'Diario')
  await expect(page.getByRole('heading', { name: 'Diario nutricional' })).toBeVisible()
  await page.getByRole('button', { name: 'Objetivos', exact: true }).click()
  await page.getByRole('button', { name: '+ Nuevo período' }).click()
  const targetForm = page.locator('form.target-form')
  await targetForm.getByLabel('Energía (kcal)').fill('1000')
  await targetForm.getByRole('button', { name: 'Crear objetivo' }).click()
  await expect(targetForm).toBeHidden()

  await page.getByRole('button', { name: '+ Registrar ingesta' }).click()
  const intakeForm = page.locator('form.intake-form')
  await intakeForm.getByLabel('Seleccionar alimento').selectOption({ label: 'Arroz snapshot E2E' })
  await intakeForm.getByLabel('Gramos').fill('100')
  await intakeForm.getByLabel('Nombre visible Opcional').fill('Desayuno snapshot')
  await intakeForm.getByRole('button', { name: 'Guardar snapshot' }).click()
  await expect(intakeForm).toBeHidden()

  const summary = page.locator('.daily-summary')
  await expect(summary.locator('.metric-card').first().locator('.metric-value')).toContainText('250')
  await expect(summary.locator('.metric-card').first()).toContainText('Objetivo 1000')
  await expect(page.getByText('Snapshot histórico · valores copiados al registrar')).toBeVisible()

  await navigate(page, 'Alimentos')
  await page.getByRole('button', { name: 'Editar', exact: true }).first().click()
  await foodForm.getByLabel('Energía (kcal)').fill('300')
  await foodForm.getByRole('button', { name: 'Confirmar cambios' }).click()
  await navigate(page, 'Diario')
  await expect(page.locator('.daily-summary .metric-card').first().locator('.metric-value')).toContainText('250')

  await page.getByRole('button', { name: 'Editar cantidad' }).click()
  const itemForm = page.locator('form.item-edit-form')
  await itemForm.getByLabel('Gramos').fill('200')
  page.once('dialog', dialog => dialog.accept())
  await itemForm.getByRole('button', { name: 'Confirmar cantidad' }).click()
  await expect(itemForm).toBeHidden()
  await expect(page.locator('.daily-summary .metric-card').first().locator('.metric-value')).toContainText('500')

  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
})
