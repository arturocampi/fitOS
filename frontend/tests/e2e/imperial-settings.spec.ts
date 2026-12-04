import { navigate, selectSettingsSection } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Perfil imperial convierte entradas sin cambiar valores canónicos', async ({ page }) => {
  const email = `imperial-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Imperial E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()

  await navigate(page, 'Ajustes')
  await selectSettingsSection(page, 'Preferencias personales')
  await page.getByLabel('Unidades').selectOption('imperial')
  await page.getByLabel('Pies').fill('5')
  await page.getByLabel('Pulgadas').fill('11')
  await page.getByLabel('Fecha de nacimiento').fill('1990-05-20')
  await page.getByLabel('Sexo al nacer').selectOption('prefer_not_to_say')
  await page.getByRole('button', { name: 'Confirmar cambios de perfil' }).click()
  await expect(page.getByRole('status')).toContainText('Perfil guardado')

  const profile = await page.evaluate(async () => {
    const response = await fetch('http://localhost:8000/api/v1/me', {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    return (await response.json()).data.profile
  })
  expect(profile.unit_system).toBe('imperial')
  expect(profile.height_cm).toBeCloseTo(180.34, 1)

  await navigate(page, 'Mi cuerpo')
  await page.getByRole('button', { name: '+ Nueva medición' }).click()
  await expect(page.getByLabel('Peso (lb)', { exact: true })).toBeVisible()
  await page.getByLabel('Peso (lb)', { exact: true }).fill('176.37')
  await page.getByRole('button', { name: 'Guardar medición' }).click()
  await expect(page.getByRole('cell', { name: /176,37 lb/ })).toBeVisible()

  const measurements = await page.evaluate(async () => {
    const response = await fetch('http://localhost:8000/api/v1/measurements', {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    return (await response.json()).data
  })
  expect(measurements[0].weight_kg).toBeCloseTo(80, 1)
})
