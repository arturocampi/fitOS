import { navigate, selectSettingsSection } from './helpers/navigation'
import { test, expect } from '@playwright/test'
import { readFile } from 'node:fs/promises'
test('Flujo real de Fase 1, sesión, CSRF y aislamiento', async ({
  page,
  browser,
}, testInfo) => {
  const externalRequests: string[] = []
  page.on('request', (request) => {
    if (!request.url().startsWith('http://localhost:'))
      externalRequests.push(request.url())
  })
  const email = `e2e-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`
  await page.goto('/login')
  await expect(page.getByRole('link', { name: 'Saltar al contenido' })).toBeAttached()
  await page.keyboard.press('Tab')
  await expect(
    page.getByRole('link', { name: 'Saltar al contenido' }),
  ).toBeFocused()
  await page
    .getByRole('button', { name: 'Crear una cuenta', exact: true })
    .click()
  await page.getByLabel('Nombre', { exact: true }).fill('Cuenta de pruebas E2E')
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Mostrar contraseña').check()
  await expect(page.getByLabel('Contraseña', { exact: true })).toHaveAttribute(
    'type',
    'text',
  )
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await expect(page).toHaveURL(/dashboard/)
  await expect(
    page.getByText('Tu historia empieza con un registro'),
  ).toBeVisible()
  await navigate(page, 'Ajustes')
  await selectSettingsSection(page, 'Preferencias personales')
  await page.getByLabel('Altura').fill('180')
  await page
    .getByRole('button', { name: 'Confirmar cambios de perfil' })
    .click()
  await expect(page.getByRole('status')).toContainText('Perfil guardado')
  await navigate(page, 'Mi cuerpo')
  for (const [date, weight, fat] of [
    ['2026-01-01', '80', '20'],
    ['2026-01-02', '78', '18'],
  ]) {
    await page
      .getByRole('button', { name: '+ Nueva medición', exact: true })
      .click()
    await page.getByLabel('Fecha', { exact: true }).fill(date!)
    await page.getByLabel('Peso (kg)', { exact: true }).fill(weight!)
    await page.getByLabel('Grasa corporal (%)', { exact: true }).fill(fat!)
    await page.getByRole('button', { name: 'Guardar medición' }).click()
    await expect(
      page.getByRole('heading', { name: 'Nueva medición', exact: true }),
    ).toHaveCount(0)
  }
  await page
    .getByRole('checkbox', { name: /Comparar medición/ })
    .nth(1)
    .check()
  await page
    .getByRole('checkbox', { name: /Comparar medición/ })
    .nth(0)
    .check()
  await page.getByRole('button', { name: 'Comparar (2/2)' }).click()
  await expect(
    page.getByRole('heading', { name: 'Comparación de mediciones' }),
  ).toBeVisible()
  await expect(
    page.getByRole('cell', { name: '-2 pp', exact: true }),
  ).toBeVisible()
  await page.route('**/api/v1/dashboard', route => route.abort(), { times: 1 })
  await navigate(page, 'Resumen')
  await expect(page.getByRole('alert')).toContainText('No se ha podido conectar')
  await page.getByRole('button', { name: 'Reintentar', exact: true }).click()
  await expect(page.getByTestId('trend-chart')).toBeVisible()
  await expect(page.getByText('2 registros en el período')).toBeVisible()
  await page.screenshot({
    path: testInfo.outputPath('dashboard.png'),
    fullPage: true,
  })
  await page.getByRole('button', { name: '7 días', exact: true }).click()
  await expect(
    page.getByText('No hay mediciones en este período.', { exact: false }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Todo', exact: true }).click()
  await expect(page.getByTestId('trend-chart')).toBeVisible()
  await navigate(page, 'Objetivos')
  await page.getByRole('button', { name: '+ Nuevo objetivo' }).click()
  await page.getByLabel('Título').fill('Meta de prueba')
  await page.getByLabel('Valor inicial').fill('80')
  await page.getByLabel('Valor objetivo').fill('75')
  await page.getByLabel('Fecha de inicio').fill('2026-01-01')
  await page.getByRole('button', { name: 'Guardar objetivo' }).click()
  await expect(
    page.getByRole('heading', { name: 'Meta de prueba' }),
  ).toBeVisible()
  await expect(
    page.getByText('40 % del recorrido', { exact: true }),
  ).toBeVisible()
  await navigate(page, 'Importar')
  const pdf = Buffer.from('%PDF-1.4\n1 0 obj <</Type /Catalog>> endobj\n%%EOF')
  await page
    .getByLabel('Seleccionar documento')
    .setInputFiles({
      name: 'informe-prueba.pdf',
      mimeType: 'application/pdf',
      buffer: pdf,
    })
  await page.getByRole('button', { name: 'Subir documento' }).click()
  await expect(
    page.getByText('Pendiente de revisión', { exact: true }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Revisar', exact: true }).click()
  await page.getByRole('button', { name: 'Transcribir nueva medición' }).click()
  await page.getByLabel('Fecha', { exact: true }).fill('2026-01-03')
  await page.getByLabel('Peso (kg)', { exact: true }).fill('77')
  await page.getByRole('button', { name: 'Guardar medición' }).click()
  await expect(
    page.getByRole('heading', { name: 'Nueva medición', exact: true }),
  ).toHaveCount(0)
  await page.getByLabel('He revisado los datos').check()
  await page.getByRole('button', { name: 'Confirmar revisión manual' }).click()
  await expect(
    page.getByText('Revisado manualmente', { exact: true }),
  ).toBeVisible()
  const downloading = page.waitForEvent('download')
  await page.getByRole('button', { name: 'Descargar', exact: true }).click()
  const download = await downloading
  expect(download.suggestedFilename()).toBe('informe-prueba.pdf')
  expect(await readFile((await download.path())!)).toEqual(pdf)
  const backend = process.env.E2E_API_URL || 'http://localhost:8000'
  const data = await page.evaluate(async (base) => {
    const response = await fetch(`${base}/api/v1/documents`, {
      credentials: 'include',
      headers: { Accept: 'application/json' },
    })
    return response.json()
  }, backend)
  const docId = data.data[0].id
  // Same-site session cookie still requires CSRF for writes.
  const csrfStatus = await page.evaluate(
    async (base) =>
      (
        await fetch(`${base}/api/v1/me/profile`, {
          method: 'PATCH',
          credentials: 'include',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({ height_cm: 170 }),
        })
      ).status,
    backend,
  )
  expect(csrfStatus).toBe(419)
  const cookie = (await page.context().cookies()).find((c) =>
    c.name.includes('session'),
  )
  expect(cookie?.httpOnly).toBe(true)
  const other = await browser.newContext({
    baseURL: process.env.E2E_BASE_URL || 'http://localhost:3000',
  })
  const second = await other.newPage()
  await second.goto('/login')
  await second
    .getByRole('button', { name: 'Crear una cuenta', exact: true })
    .click()
  await second.getByLabel('Nombre', { exact: true }).fill('Segunda cuenta')
  await second.getByLabel('Correo electrónico').fill(`second-${email}`)
  await second.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await second.getByLabel('Confirmar contraseña').fill('Password12345')
  await second
    .getByRole('button', { name: 'Crear cuenta', exact: true })
    .click()
  await expect(second).toHaveURL(/dashboard/)
  const forbidden = await second.evaluate(
    async ({ base, id }) =>
      (
        await fetch(`${base}/api/v1/documents/${id}/download`, {
          credentials: 'include',
          headers: { Accept: 'application/json' },
        })
      ).status,
    { base: backend, id: docId },
  )
  expect(forbidden).toBe(403)
  await other.close()
  expect(
    await page.evaluate(
      () => document.documentElement.scrollWidth <= window.innerWidth,
    ),
  ).toBe(true)
  await page.getByRole('button', { name: 'Cerrar sesión' }).click()
  await expect(page).toHaveURL(/login/)
  await page.getByLabel('Correo electrónico').fill(email)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Mantener la sesión iniciada').check()
  await page
    .getByRole('button', { name: 'Iniciar sesión', exact: true })
    .click()
  await expect(page).toHaveURL(/dashboard/)
  await expect(page.getByText('3 registros en el período')).toBeVisible()
  expect(externalRequests).toEqual([])
  await page.getByRole('button', { name: 'Cerrar sesión' }).click()
  await expect(page).toHaveURL(/login/)
})
