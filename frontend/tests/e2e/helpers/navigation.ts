import { expect, type Page } from '@playwright/test'

export async function openNavigation(page: Page) {
  // Registration submits asynchronously; wait for the authenticated shell
  // before choosing the desktop or mobile navigation interaction.
  await expect(page).not.toHaveURL(/\/login(?:[?#]|$)/)
  await expect(page.locator('.app-shell')).toBeVisible()
  const toggle = page.getByRole('button', { name: 'Abrir menú', exact: true })
  if (await toggle.isVisible() && await toggle.getAttribute('aria-expanded') !== 'true') await toggle.click()
  const navigation = page.getByRole('navigation', { name: 'Navegación principal' })
  await expect(navigation).toBeVisible()
  return navigation
}

export async function navigate(page: Page, label: string) {
  const navigation = await openNavigation(page)
  const link = navigation.getByRole('link', { name: label, exact: true })
  const path = await link.getAttribute('href')
  await link.click()
  await expect(page).toHaveURL(new RegExp(`${path}$`))
}

export async function selectSettingsSection(page: Page, label: string) {
  await expect(page.getByRole('heading', { name: 'Ajustes', exact: true })).toBeVisible()
  const picker = page.getByLabel('Apartado de ajustes', { exact: true })
  if (await picker.isVisible()) await picker.selectOption({ label })
  else await page.getByRole('tab', { name: label, exact: true }).click()
}
