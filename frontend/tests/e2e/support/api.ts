import type { Locator, Page, Request } from '@playwright/test'

export function matchesPanel(page: Page): Locator {
  return page.getByRole('tabpanel')
}

export function collectionSummary(page: Page): Locator {
  return page
    .getByRole('group', { name: /Filtro de período/ })
    .locator('xpath=following-sibling::p')
}

const PIXEL = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
  'base64',
)

export const meta = {
  stale: false,
  source: 'live',
  last_synced_at: '2026-12-03T15:00:00Z',
  window_from: '2026-11-03',
  window_to: '2027-01-02',
  complete: true,
}

export const championships = [
  {
    id: 2,
    name: 'Premier League',
    code: 'PL',
    country: 'England',
    emblem_url: 'https://crests.football-data.org/PL.png',
  },
  {
    id: 1,
    name: 'Campeonato Brasileiro Série A',
    code: 'BSA',
    country: 'Brazil',
    emblem_url: 'https://crests.football-data.org/BSA.png',
  },
]

function isoOnSaoPauloDay(offsetDays: number, hour = 20): string {
  const now = new Date()
  const today = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'America/Sao_Paulo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(now)
  const [year, month, day] = today.split('-').map(Number)
  const utc = new Date(
    Date.UTC(year ?? 2026, (month ?? 1) - 1, (day ?? 1) + offsetDays, hour, 0, 0),
  )
  return utc.toISOString().replace('.000Z', 'Z')
}

export function plFixtures() {
  return [
    {
      id: 101,
      championship: { id: 2, name: 'Premier League', code: 'PL' },
      home_team: {
        id: 25,
        name: 'Arsenal FC',
        crest_url: 'https://crests.football-data.org/57.png',
      },
      away_team: {
        id: 26,
        name: 'Chelsea FC',
        crest_url: 'https://crests.football-data.org/61.png',
      },
      scheduled_at: isoOnSaoPauloDay(0),
      status: 'TIMED',
      venue: null,
      score: { home: null, away: null },
    },
    {
      id: 102,
      championship: { id: 2, name: 'Premier League', code: 'PL' },
      home_team: {
        id: 26,
        name: 'Chelsea FC',
        crest_url: 'https://crests.football-data.org/61.png',
      },
      away_team: {
        id: 25,
        name: 'Arsenal FC',
        crest_url: 'https://crests.football-data.org/57.png',
      },
      scheduled_at: isoOnSaoPauloDay(2),
      status: 'TIMED',
      venue: null,
      score: { home: null, away: null },
    },
  ]
}

export function plResults() {
  return [
    {
      id: 201,
      championship: { id: 2, name: 'Premier League', code: 'PL' },
      home_team: {
        id: 25,
        name: 'Arsenal FC',
        crest_url: 'https://crests.football-data.org/57.png',
      },
      away_team: {
        id: 26,
        name: 'Chelsea FC',
        crest_url: 'https://crests.football-data.org/61.png',
      },
      scheduled_at: isoOnSaoPauloDay(-2, 16),
      status: 'FINISHED',
      venue: null,
      score: { home: 2, away: 0 },
    },
  ]
}

export const arsenalTeam = {
  id: 25,
  name: 'Arsenal FC',
  short_name: 'Arsenal',
  crest_url: 'https://crests.football-data.org/57.png',
}

export const unitedTeam = {
  id: 39,
  name: 'Manchester United FC',
  short_name: 'Man United',
  crest_url: 'https://crests.football-data.org/66.png',
}

type JsonHandler = (
  request: Request,
) => { status?: number; body: unknown } | Promise<{ status?: number; body: unknown }>

export async function mockApi(
  page: Page,
  handlers: Record<string, JsonHandler | { status?: number; body: unknown }> = {},
): Promise<{ requests: string[] }> {
  const requests: string[] = []

  await page.route('**/api/**', async (route) => {
    const url = new URL(route.request().url())
    const key = `${route.request().method()} ${url.pathname}${url.search}`
    requests.push(key)

    const matchKey = Object.keys(handlers).find((pattern) => {
      if (pattern.endsWith('*')) {
        return key.startsWith(pattern.slice(0, -1))
      }
      return key === pattern
    })

    if (!matchKey) {
      throw new Error(`Unexpected API request: ${key}`)
    }

    const handler = handlers[matchKey]
    const resolved = typeof handler === 'function' ? await handler(route.request()) : handler
    await route.fulfill({
      status: resolved.status ?? 200,
      contentType: 'application/json',
      body: JSON.stringify(resolved.body),
    })
  })

  await page.route('https://crests.football-data.org/**', async (route) => {
    await route.fulfill({ status: 200, contentType: 'image/png', body: PIXEL })
  })

  return { requests }
}

export function envelope(data: unknown, extraMeta: Record<string, unknown> = {}) {
  return { data, meta: { ...meta, ...extraMeta } }
}
