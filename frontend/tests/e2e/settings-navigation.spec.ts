import { test, expect } from '@playwright/test'
import { navigate, selectSettingsSection } from './helpers/navigation'

test('Ajustes por apartados: teclado, borradores, enlaces directos y selector móvil y pestañas desktop', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 })
  const errors: string[] = []
  page.on('pageerror', error => errors.push(error.message))
  await page.goto('/login')
  await page.getByRole('button', { name: 'Crear una cuenta', exact: true }).click()
  await page.getByLabel('Nombre', { exact: true }).fill('Navegación de ajustes')
  await page.getByLabel('Correo electrónico').fill(`settings-tabs-${Date.now()}-${Math.random().toString(16).slice(2)}@example.test`)
  await page.getByLabel('Contraseña', { exact: true }).fill('Password12345')
  await page.getByLabel('Confirmar contraseña').fill('Password12345')
  await page.getByRole('button', { name: 'Crear cuenta', exact: true }).click()
  await navigate(page, 'Ajustes')

  const tabs = page.getByRole('tablist', { name: 'Apartados de ajustes' })
  const account = tabs.getByRole('tab', { name: 'Cuenta', exact: true })
  const preferences = tabs.getByRole('tab', { name: 'Preferencias personales', exact: true })
  await expect(tabs.getByRole('tab')).toHaveCount(5)
  await expect(account).toHaveAttribute('aria-selected', 'true')
  await expect(page.getByRole('tabpanel')).toHaveCount(1)
  await expect(page.getByRole('form', { name: 'Seguridad', exact: true })).toHaveCount(0)
  await page.getByLabel('Nombre', { exact: true }).fill('Borrador de nombre')

  await account.focus()
  await page.keyboard.press('ArrowRight')
  const security = tabs.getByRole('tab', { name: 'Seguridad', exact: true })
  await expect(security).toBeFocused()
  await expect(security).toHaveAttribute('aria-selected', 'true')
  const passwordForm = page.getByRole('form', { name: 'Seguridad', exact: true })
  await passwordForm.getByLabel('Nueva contraseña', { exact: true }).fill('BorradorPassword123')
  await security.focus()
  await page.keyboard.press('End')
  const meals = tabs.getByRole('tab', { name: 'Comidas importadas', exact: true })
  await expect(meals).toBeFocused()
  await expect(page.getByRole('tabpanel')).toHaveAccessibleName('Comidas importadas')
  await page.keyboard.press('ArrowRight')
  await expect(account).toBeFocused()
  await expect(page.getByLabel('Nombre', { exact: true })).toHaveValue('Borrador de nombre')
  await page.keyboard.press('ArrowLeft')
  await expect(meals).toBeFocused()
  await page.keyboard.press('Home')
  await expect(account).toBeFocused()

  await preferences.click()
  await page.getByLabel('Altura (cm, opcional)').fill('182')
  await security.click()
  await expect(passwordForm.getByLabel('Nueva contraseña', { exact: true })).toHaveValue('BorradorPassword123')
  await preferences.click()
  await expect(page.getByLabel('Altura (cm, opcional)')).toHaveValue('182')
  await page.getByRole('button', { name: 'Confirmar cambios de perfil', exact: true }).click()
  await expect(page.getByRole('status')).toContainText('Perfil guardado')
  await account.click()
  await expect(page.getByLabel('Nombre', { exact: true })).toHaveValue('Borrador de nombre')
  await expect(page.getByRole('status')).toHaveCount(0)
  await preferences.click()
  await expect(page).toHaveURL(/\/settings\?section=preferences$/)
  await page.reload()
  await expect(preferences).toHaveAttribute('aria-selected', 'true')
  await expect(page.getByLabel('Altura (cm, opcional)')).toHaveValue('182')
  await account.click()
  await expect(page.getByLabel('Nombre', { exact: true })).toHaveValue('Navegación de ajustes')
  await security.click()
  await expect(passwordForm.getByLabel('Nueva contraseña', { exact: true })).toHaveValue('')

  for (const width of [320, 768, 1024, 1025, 1440]) {
    await page.setViewportSize({ width, height: 900 })
    const picker = page.getByLabel('Apartado de ajustes', { exact: true })
    if (width <= 1024) {
      await expect(tabs).toHaveCount(0)
      await expect(picker).toBeVisible()
    } else {
      await expect(tabs).toBeVisible()
      await expect(picker).not.toBeVisible()
    }
    for (const label of ['Cuenta', 'Seguridad', 'Apariencia', 'Preferencias personales', 'Comidas importadas']) {
      await selectSettingsSection(page, label)
      if (width <= 1024) await expect(picker.locator('option:checked')).toHaveText(label)
      await expect(page.getByRole('tabpanel')).toHaveCount(1)
      await expect(page.getByRole('tabpanel')).toHaveAccessibleName(label)
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true)
    }
    await selectSettingsSection(page, 'Apariencia')
    await expect(page.getByRole('link', { name: 'Probar estilos', exact: true })).toBeVisible()
    if (width === 768) {
      await page.getByRole('region', { name: 'Apariencia', exact: true }).getByRole('button').click()
      await expect(page.locator('html')).toHaveClass(/light/)
      await page.reload()
      await expect(picker).toHaveValue('appearance')
      await expect(page.getByRole('tabpanel')).toHaveAccessibleName('Apariencia')
    }
    if (width === 1440) {
      await account.hover()
      expect(await account.evaluate(element => getComputedStyle(element).color)).toBe('rgb(21, 37, 54)')
    }
    await page.evaluate(() => { (document.activeElement as HTMLElement | null)?.blur(); window.scrollTo(0, 0) })
    await page.screenshot({ path: test.info().outputPath(`settings-tabs-${width}.png`), fullPage: true })
  }
  await page.goto('/settings?section=unknown')
  await expect(account).toHaveAttribute('aria-selected', 'true')
  expect(errors).toEqual([])
})
