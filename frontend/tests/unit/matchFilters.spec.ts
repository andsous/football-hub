import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { shiftGroupKey } from '@/utils/datetime'
import {
  featuredFixture,
  listedWithoutFeatured,
  matchInVenue,
  matchPassesFilters,
} from '@/utils/matchFilters'
import { makeMatch } from '../fixtures/matches'

describe('matchFilters', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-12-03T15:00:00.000Z'))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  const home = makeMatch({
    id: 1,
    home_team: { id: 25, name: 'Arsenal FC', crest_url: null },
    away_team: { id: 26, name: 'Chelsea FC', crest_url: null },
    scheduled_at: '2026-12-03T20:00:00Z',
  })
  const away = makeMatch({
    id: 2,
    home_team: { id: 26, name: 'Chelsea FC', crest_url: null },
    away_team: { id: 25, name: 'Arsenal FC', crest_url: null },
    scheduled_at: `${shiftGroupKey('2026-12-03', 2)}T20:00:00Z`,
  })
  const later = makeMatch({
    id: 3,
    scheduled_at: `${shiftGroupKey('2026-12-03', 8)}T20:00:00Z`,
  })

  it('does not compare team names when deciding venue', () => {
    expect(matchInVenue(home, 25, 'home')).toBe(true)
    expect(matchInVenue(home, 25, 'away')).toBe(false)
    expect(matchInVenue(away, 25, 'away')).toBe(true)
    expect(matchInVenue(home, null, 'home')).toBe(true)
  })

  it('combines period and venue filters', () => {
    const matches = [home, away, later]
    const visible = matches.filter((match) =>
      matchPassesFilters(match, {
        period: 'week',
        direction: 'future',
        venue: 'home',
        teamId: 25,
      }),
    )
    expect(visible.map((match) => match.id)).toEqual([1])
  })

  it('keeps an empty collection empty', () => {
    expect(
      [].filter((match) =>
        matchPassesFilters(match, {
          period: 'today',
          direction: 'future',
          venue: 'all',
          teamId: 25,
        }),
      ),
    ).toEqual([])
  })

  it('reports a filter miss when the source collection is not empty', () => {
    const visible = [home].filter((match) =>
      matchPassesFilters(match, {
        period: 'today',
        direction: 'future',
        venue: 'away',
        teamId: 25,
      }),
    )
    expect(visible).toHaveLength(0)
    expect(`Exibindo ${visible.length} de 1 resultados disponíveis`).toBe(
      'Exibindo 0 de 1 resultados disponíveis',
    )
  })

  it('features the first upcoming match and excludes it from the list', () => {
    const filtered = [home, away]
    const featured = featuredFixture(filtered, 'fixtures')
    const listed = listedWithoutFeatured(filtered, featured)
    expect(featured?.id).toBe(1)
    expect(listed.map((match) => match.id)).toEqual([2])
    expect(featuredFixture(filtered, 'results')).toBeNull()
    expect(listedWithoutFeatured([], null)).toEqual([])
  })
})
