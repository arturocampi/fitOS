import { navigate } from './helpers/navigation'
import { test, expect } from '@playwright/test'

test('Importa CSV con revisión, conserva fechas, muestra resúmenes y evita duplicados', async ({ page }) => {
  const email = `mfp-e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Importación E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await navigate(page, 'Importar')

  const panel = page.locator('.mfp-import-panel')
  await panel.getByLabel('Archivos CSV de MyFitnessPal').setInputFiles([
    { name: 'medidas.csv', mimeType: 'text/csv', buffer: Buffer.from('Fecha,Peso\r\n2026-01-02,75.2\r\n') },
    { name: 'nutricion.csv', mimeType: 'text/csv', buffer: Buffer.from('Fecha,Comida,Calorías,Grasa (g),Carbohidratos (g),Fibra,Proteínas (g),export_headers.note\r\n2026-01-02,Desayuno,300,10,40,,15,Nota de prueba\r\n') },
    { name: 'ejercicios.csv', mimeType: 'text/csv', buffer: Buffer.from('Fecha,Ejercicio,Tipo,Pasos\r\n2026-01-02,Ajuste,Cardio,2000\r\n') },
  ])
  await expect(panel.getByText('Unidad de peso: kg', { exact: false })).toBeVisible()
  await expect(panel.locator('select')).toHaveCount(0)
  await panel.getByRole('button', { name: 'Previsualizar importación' }).click()
  await expect(panel.getByRole('heading', { name: 'Revisa la importación' })).toBeVisible()
  await expect(panel).toContainText('2 nuevos · 0 duplicados · 0 conflictos')
  await expect(panel).toContainText('Ejercicios (omitido)')
  await expect(panel.getByRole('button', { name: 'Confirmar importación', exact: true })).toBeDisabled()
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
  await page.screenshot({ path: test.info().outputPath('myfitnesspal-preview.png'), fullPage: true })
  await panel.getByRole('checkbox').check()
  await panel.getByRole('button', { name: 'Confirmar importación', exact: true }).click()
  await expect(panel.getByRole('status')).toContainText('Importación completada: 2 registros nuevos')

  await panel.getByRole('button', { name: 'Previsualizar importación' }).click()
  await expect(panel).toContainText('0 nuevos · 2 duplicados · 0 conflictos')
  await expect(panel.getByRole('button', { name: 'Confirmar importación', exact: true })).toBeDisabled()

  await navigate(page, 'Diario')
  await page.getByLabel('Fecha', { exact: true }).fill('2026-01-02')
  await page.getByLabel('Fecha', { exact: true }).dispatchEvent('change')
  await expect(page.getByRole('heading', { name: 'Desayuno', exact: true })).toBeVisible()
  await expect(page.locator('.daily-summary .metric-card').first().locator('.metric-value')).toContainText('300')
  await expect(page.locator('.daily-summary .metric-card').last()).toContainText('Dato incompleto')
  await expect(page.getByText('Resumen por comida · sin detalle de alimentos, gramos ni hora')).toBeVisible()
  await expect(page.getByText('Nota de prueba')).toBeVisible()
  await expect(page.getByText('Sin ingestas este día')).toHaveCount(0)

  await navigate(page, 'Mi cuerpo')
  await expect(page.getByRole('cell', { name: '02/01/2026', exact: true })).toBeVisible()
  await expect(page.getByRole('cell', { name: 'MyFitnessPal · CSV', exact: true })).toBeVisible()
  await page.getByRole('button', { name: 'Editar', exact: true }).click()
  const measurementForm = page.locator('form.form-panel')
  await expect(measurementForm.getByLabel('Fecha', { exact: false })).toHaveValue('02/01/2026')
  await expect(measurementForm.locator('input[type="datetime-local"]')).toHaveCount(0)
  await measurementForm.getByLabel('Peso (kg)').fill('75.3')
  await measurementForm.getByRole('button', { name: 'Confirmar cambios' }).click()
  await expect(page.getByRole('cell', { name: /75,3/ })).toBeVisible()
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)

  await navigate(page, 'Diario')
  await page.getByLabel('Fecha', { exact: true }).fill('2026-01-02')
  await page.getByLabel('Fecha', { exact: true }).dispatchEvent('change')
  page.once('dialog', dialog => dialog.accept())
  await page.getByRole('button', { name: 'Eliminar resumen' }).click()
  await expect(page.getByRole('heading', { name: 'Sin ingestas este día' })).toBeVisible()
})
