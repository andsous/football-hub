import { expect, test, type Page } from '@playwright/test'
import { championships, envelope, mockApi, plFixtures } from './support/api'

async function seed(page: Page): Promise<void> {
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
  })
}

async function assertNoHorizontalOverflow(page: Page): Promise<void> {
  const overflow = await page.evaluate(
    () => document.documentElement.scrollWidth - window.innerWidth,
  )
  expect(overflow).toBeLessThanOrEqual(1)
}

test('persists a collapsed sidebar on desktop', async ({ page }) => {
  await seed(page)
  await page.setViewportSize({ width: 1440, height: 900 })
  await page.goto('/')
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
  await page.getByRole('button', { name: 'Recolher navegação' }).click()
  await expect(page.getByRole('button', { name: 'Expandir navegação' })).toBeVisible()
  expect(await page.evaluate(() => localStorage.getItem('football-hub.sidebar-expanded'))).toBe('0')
  await page.screenshot({ path: 'test-results/evidence/desktop-collapsed.png', fullPage: true })
})

test('opens the mobile drawer, closes it with Escape and restores focus', async ({ page }) => {
  await seed(page)
  await page.setViewportSize({ width: 390, height: 844 })
  await page.goto('/')
  const menu = page.getByRole('button', { name: 'Abrir navegação' })
  await menu.click()
  await expect(page.getByRole('dialog')).toBeVisible()
  await page.keyboard.press('Escape')
  await expect(page.getByRole('dialog')).toHaveCount(0)
  await expect(menu).toBeFocused()
  await page.screenshot({ path: 'test-results/evidence/mobile-390.png', fullPage: true })
})

test('keyboard can move from search to championship options', async ({ page }) => {
  await seed(page)
  await page.setViewportSize({ width: 1920, height: 1080 })
  await page.goto('/')
  await page.getByRole('combobox', { name: 'Pesquisar time' }).focus()
  await page.keyboard.press('Tab')
  await expect(page.getByRole('button', { name: 'Atualizar consulta atual' })).toBeFocused()
})

const widths = [360, 390, 768, 1024, 1440, 1920]

for (const width of widths) {
  test(`has no horizontal overflow at ${width}px`, async ({ page }) => {
    await seed(page)
    await page.setViewportSize({ width, height: 800 })
    await page.goto('/')
    await expect(page.getByRole('heading', { name: 'Central de Futebol' })).toBeVisible()
    await assertNoHorizontalOverflow(page)
  })
}
