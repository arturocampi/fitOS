import { navigate } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Biblioteca privada de ejercicios', async ({ page }) => {
  const email =
    'exercise-e2e-' +
    Date.now() +
    '-' +
    Math.random().toString(16).slice(2) +
    '@example.test'

  await page.goto('/login')
  await page
    .getByRole('button', { name: 'Crear una cuenta', exact: true })
    .click()
  await page.getByLabel('Nombre', { exact: true }).fill('Ejercicios E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard/)

  await navigate(page, 'Ejercicios')
  await expect(
    page.getByRole('heading', { name: 'Mis ejercicios' }),
  ).toBeVisible()
  await expect(page.getByText('Tu biblioteca está vacía')).toBeVisible()

  await page
    .getByRole('button', { name: '+ Nuevo ejercicio', exact: true })
    .click()
  const exerciseForm = page.locator('form.form-panel')
  await exerciseForm
    .getByLabel('Nombre', { exact: true })
    .fill('Press inclinado E2E')
  await exerciseForm.getByText('Pecho', { exact: true }).click()
  await exerciseForm.getByText('Mancuernas', { exact: true }).click()
  await exerciseForm
    .getByLabel('Instrucciones')
    .fill('Movimiento controlado de prueba.')
  await exerciseForm
    .getByRole('button', { name: 'Guardar ejercicio' })
    .click()

  await expect(page.getByText('Press inclinado E2E')).toBeVisible()
  await expect(page.getByRole('cell', { name: 'Mancuernas' })).toBeVisible()

  page.once('dialog', (dialog) => dialog.accept())
  await page.getByRole('button', { name: 'Archivar', exact: true }).click()
  await expect(page.getByText('Tu biblioteca está vacía')).toBeVisible()

  await page.getByLabel('Estado').selectOption('archived')
  await page.getByRole('button', { name: 'Filtrar', exact: true }).click()
  await expect(page.getByText('Press inclinado E2E')).toBeVisible()
  await expect(page.getByText('Archivado', { exact: true })).toBeVisible()

  page.once('dialog', (dialog) => dialog.accept())
  await page.getByRole('button', { name: 'Reactivar', exact: true }).click()
  await expect(page.getByText('Tu biblioteca está vacía')).toBeVisible()

  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true)
  await page.getByRole('button', { name: 'Cerrar sesión' }).click()
  await expect(page).toHaveURL(/login/)
})
