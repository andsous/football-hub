import { expect, test } from '@playwright/test'
import { championships, envelope, mockApi, plFixtures } from './support/api'

test('keeps the latest championship when a slower response finishes later', async ({ page }) => {
  const firstFixture = plFixtures()[0]
  await mockApi(page, {
    'GET /api/championships': { body: envelope(championships) },
    'GET /api/championships/2/fixtures': async () => {
      await new Promise((resolve) => setTimeout(resolve, 400))
      return {
        body: envelope([
          {
            ...firstFixture,
            id: 901,
            home_team: { id: 90, name: 'Slow Home FC', crest_url: null },
            away_team: { id: 91, name: 'Slow Away FC', crest_url: null },
          },
        ]),
      }
    },
    'GET /api/championships/1/fixtures': {
      body: envelope([
        {
          id: 801,
          championship: { id: 1, name: 'Campeonato Brasileiro Série A', code: 'BSA' },
          home_team: { id: 70, name: 'SE Palmeiras', crest_url: null },
          away_team: { id: 71, name: 'CR Flamengo', crest_url: null },
          scheduled_at: '2026-12-10T20:00:00Z',
          status: 'TIMED',
          venue: null,
          score: { home: null, away: null },
        },
      ]),
    },
  })

  await page.goto('/')
  await page.getByRole('option', { name: /Campeonato Brasileiro/ }).click()
  await expect(page.getByRole('heading', { name: 'Campeonato Brasileiro Série A' })).toBeVisible()
  await expect(page.getByText('SE Palmeiras')).toBeVisible()
  await expect.poll(async () => page.getByText('Slow Home FC').count(), { timeout: 900 }).toBe(0)
})
