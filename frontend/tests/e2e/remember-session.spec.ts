import { test, expect } from '@playwright/test'

test('Mantener sesión recupera el acceso sin la cookie de sesión', async ({ page, context }) => {
  const email = `remember-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Remember E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await page.getByRole('button', { name: 'Cerrar sesión' }).click()

  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Mantener la sesión iniciada').check()
  await page.getByRole('button', { name: 'Iniciar sesión' }).click()
  await expect(page).toHaveURL(/dashboard/)

  const cookies = await context.cookies()
  const recaller = cookies.find((cookie) => cookie.name.startsWith('remember_web_'))
  expect(recaller).toBeTruthy()
  expect(recaller!.expires).toBeGreaterThan(0)
  await context.clearCookies()
  await context.addCookies([recaller!])
  await page.goto('/dashboard')
  await expect(page.getByRole('heading', { name: 'Tu evolución' })).toBeVisible()
})
