import { expect, test } from '@playwright/test'
import {
  arsenalTeam,
  championships,
  envelope,
  matchesPanel,
  mockApi,
  plFixtures,
  plResults,
  unitedTeam,
} from './support/api'

test('searches teams and selects one explicitly', async ({ page }) => {
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
    'GET /api/teams/search*': { body: envelope([unitedTeam, arsenalTeam]) },
    'GET /api/teams/39/results': {
      body: envelope(plResults(), { team: unitedTeam }),
    },
    'GET /api/teams/39/fixtures': { body: envelope([], { team: unitedTeam }) },
  })

  await page.goto('/')
  await page.getByRole('combobox', { name: 'Pesquisar time' }).fill('United')
  await expect(page.getByRole('option', { name: /Manchester United/ })).toBeVisible()
  await expect(page.getByRole('option', { name: /Arsenal/ })).toBeVisible()
  await page.getByRole('option', { name: /Manchester United/ }).click()
  await expect(page.getByRole('heading', { name: 'Manchester United FC' })).toBeVisible()
  await page.getByRole('tab', { name: 'Resultados recentes' }).click()
  await page.getByRole('tab', { name: 'Próximas partidas' }).click()
  await expect(
    matchesPanel(page).getByText('Nenhuma partida programada', { exact: true }),
  ).toBeVisible()
})
