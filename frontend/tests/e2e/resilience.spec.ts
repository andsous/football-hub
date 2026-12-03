import { expect, test } from '@playwright/test'
import { championships, envelope, matchesPanel, mockApi, plFixtures } from './support/api'

test('distinguishes stale, incomplete, empty and retryable failure', async ({ page }) => {
  let fixturesCalls = 0
  await mockApi(page, {
    'GET /api/championships': {
      body: envelope(championships, { complete: false, source: 'database' }),
    },
    'GET /api/championships/2/fixtures': async () => {
      fixturesCalls += 1
      if (fixturesCalls === 1) {
        return {
          status: 503,
          body: { message: 'Os dados estão temporariamente indisponíveis.' },
        }
      }
      return {
        body: envelope(plFixtures(), { stale: true, source: 'database' }),
      }
    },
    'GET /api/championships/1/fixtures': {
      body: envelope([]),
    },
  })

  await page.goto('/')
  await expect(page.getByRole('alert')).toContainText('indisponíveis')
  await page.getByRole('button', { name: 'Tentar novamente' }).click()
  await expect(page.getByText('Dados desatualizados')).toBeVisible()
  await expect(page.getByText('Arsenal FC').first()).toBeVisible()
  await expect(page.getByText('Cobertura incompleta')).toBeVisible()

  await page.getByRole('option', { name: /Campeonato Brasileiro/ }).click()
  await expect(
    matchesPanel(page).getByText('Nenhuma partida programada', { exact: true }),
  ).toBeVisible()
})
