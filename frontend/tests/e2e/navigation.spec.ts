import { expect, test } from '@playwright/test'
import {
  arsenalTeam,
  championships,
  envelope,
  matchesPanel,
  mockApi,
  plFixtures,
  plResults,
} from './support/api'

test('opens a team from a match side and returns to the championship', async ({ page }) => {
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
    'GET /api/championships/2/results': { body: envelope(plResults()) },
    'GET /api/teams/25/fixtures': { body: envelope(plFixtures(), { team: arsenalTeam }) },
    'GET /api/teams/25/results': { body: envelope(plResults(), { team: arsenalTeam }) },
  })

  await page.goto('/')
  await page.getByRole('tab', { name: 'Resultados recentes' }).click()
  await page.getByRole('button', { name: 'Consultar Arsenal FC' }).first().click()
  await expect(page.getByRole('heading', { name: 'Arsenal FC' })).toBeVisible()
  await expect(page.getByRole('tab', { name: 'Resultados recentes' })).toHaveAttribute(
    'aria-selected',
    'true',
  )
  await expect(page).toHaveURL(/team=25/)
  await page.getByRole('button', { name: 'Voltar ao campeonato' }).click()
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
})

test('restores championship and team URLs, filters, reload and history', async ({ page }) => {
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': { body: envelope(plFixtures()) },
    'GET /api/championships/2/results': { body: envelope(plResults()) },
    'GET /api/teams/25/fixtures': { body: envelope([], { team: arsenalTeam }) },
    'GET /api/teams/25/results': { body: envelope(plResults(), { team: arsenalTeam }) },
  })

  await page.goto('/?championship=PL&view=results')
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
  await expect(page.getByRole('tab', { name: 'Resultados recentes' })).toHaveAttribute(
    'aria-selected',
    'true',
  )

  await page.goto('/?team=25&view=fixtures')
  await expect(page.getByRole('heading', { name: 'Arsenal FC' })).toBeVisible()
  await expect(
    matchesPanel(page).getByText('Nenhuma partida programada', { exact: true }),
  ).toBeVisible()

  await page.goto('/?team=25&view=results&period=7d&venue=home')
  await expect(page.getByRole('button', { name: 'Mandante' })).toHaveAttribute(
    'aria-pressed',
    'true',
  )
  await expect(page.getByRole('button', { name: '7 dias' })).toHaveAttribute('aria-pressed', 'true')

  await page.reload()
  await expect(page.getByRole('heading', { name: 'Arsenal FC' })).toBeVisible()
  await expect(page.getByRole('button', { name: 'Mandante' })).toHaveAttribute(
    'aria-pressed',
    'true',
  )

  await page.getByRole('button', { name: 'Voltar ao campeonato' }).click()
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
  await page.goBack()
  await expect(page.getByRole('heading', { name: 'Arsenal FC' })).toBeVisible()
  await page.goForward()
  await expect(page.getByRole('heading', { name: 'Premier League' })).toBeVisible()
})
