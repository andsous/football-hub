import { expect, test } from '@playwright/test'
import {
  arsenalTeam,
  championships,
  collectionSummary,
  envelope,
  matchesPanel,
  mockApi,
  plFixtures,
} from './support/api'

test('applies local period and venue filters without extra HTTP calls', async ({ page }) => {
  const api = await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
    'GET /api/teams/25/fixtures': { body: envelope(plFixtures(), { team: arsenalTeam }) },
  })

  await page.goto('/')
  await page.getByRole('button', { name: 'Consultar Arsenal FC' }).first().click()
  await expect(page.getByRole('heading', { name: 'Arsenal FC' })).toBeVisible()
  const afterOpen = api.requests.filter((item) => item.includes('/api/teams/25/fixtures')).length

  await page.getByRole('button', { name: 'Hoje', exact: true }).click()
  await expect(collectionSummary(page)).toHaveText('Exibindo 1 de 2 partidas programadas')
  await page.getByRole('button', { name: 'Mandante' }).click()
  await expect(collectionSummary(page)).toHaveText('Exibindo 1 de 2 partidas programadas')
  await page.getByRole('button', { name: 'Visitante' }).click()
  await expect(
    matchesPanel(page).getByText('Nenhuma partida com estes filtros', { exact: true }),
  ).toBeVisible()
  await page.getByRole('button', { name: 'Limpar filtros' }).click()
  await expect(collectionSummary(page)).toHaveText('2 partidas programadas')

  const afterFilters = api.requests.filter((item) => item.includes('/api/teams/25/fixtures')).length
  expect(afterFilters).toBe(afterOpen)
})
