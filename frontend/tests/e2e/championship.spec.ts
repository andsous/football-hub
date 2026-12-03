import { expect, test } from '@playwright/test'
import { championships, envelope, mockApi, plFixtures, plResults } from './support/api'

test('loads championships and switches between fixtures and results', async ({ page }) => {
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
    'GET /api/championships/2/results': { body: envelope(plResults()) },
    'GET /api/championships/1/fixtures': { body: envelope([]) },
  })

  await page.goto('/')
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
  await expect(page.getByText('Arsenal FC').first()).toBeVisible()

  await page.getByRole('tab', { name: 'Resultados recentes' }).click()
  await expect(page.getByLabel('Placar 2 a 0')).toBeVisible()
  await expect(page.getByRole('tab', { name: 'Resultados recentes' })).toHaveAttribute(
    'aria-selected',
    'true',
  )
})
