import { navigate } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Biblioteca privada de alimentos y raciones', async ({ page }) => {
  const email = `food-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`

  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Nutrición E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()

  await navigate(page, 'Alimentos')
  await expect(page.getByRole('heading', { name: 'Mis alimentos' })).toBeVisible()
  await expect(page.getByText('Tu biblioteca de alimentos está vacía')).toBeVisible()

  await page.getByRole('button', { name: '+ Nuevo alimento', exact: true }).click()
  const form = page.locator('form.food-form')
  await form.getByLabel('Nombre', { exact: true }).fill('Yogur E2E')
  await form.getByLabel('Marca Opcional').fill('Marca E2E')
  await form.getByLabel('Energía (kcal)').fill('250')
  await form.getByLabel('Proteína (g)').fill('10')
  await form.getByLabel('Carbohidratos (g)').fill('20')
  await form.getByLabel('Grasa (g)').fill('10')
  await form.getByLabel('Fibra (g)').fill('5')
  await form.getByRole('button', { name: 'Guardar alimento' }).click()

  await expect(page.getByRole('cell', { name: /Yogur E2E/ })).toBeVisible()
  await page.getByRole('button', { name: 'Ver raciones' }).click()
  await expect(page.getByRole('heading', { name: 'Yogur E2E' })).toBeVisible()
  await expect(page.getByText(/Estimación por macros: 220 kcal/)).toBeVisible()

  const servingForm = page.locator('form.serving-form')
  await servingForm.getByLabel('Nombre de la ración').fill('Vaso pequeño')
  await servingForm.getByLabel('Gramos').fill('30.125')
  await servingForm.getByRole('button', { name: 'Añadir ración' }).click()
  await expect(page.getByText('Vaso pequeño')).toBeVisible()
  await expect(page.getByText('75,31 kcal')).toBeVisible()

  await page.getByRole('button', { name: 'Editar', exact: true }).first().click()
  await form.getByLabel('Energía (kcal)').fill('300')
  await form.getByLabel('Proteína (g)').fill('12')
  await form.getByRole('button', { name: 'Confirmar cambios' }).click()
  await expect(page.getByText('90,38 kcal')).toBeVisible()
  await expect(page.getByText('3,615 g')).toBeVisible()

  await page.getByLabel('Buscar por nombre o marca').fill('MARCA E2E')
  await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
  await expect(page.getByRole('cell', { name: /Yogur E2E/ })).toBeVisible()

  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
  await page.getByRole('button', { name: 'Cerrar sesión' }).click()
  await expect(page).toHaveURL(/login/)
})
