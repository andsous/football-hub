import type { FootballMatch } from '@/types/football'

export function makeMatch(overrides: Partial<FootballMatch> = {}): FootballMatch {
  return {
    id: 1,
    championship: { id: 10, name: 'Premier League', code: 'PL' },
    home_team: { id: 25, name: 'Arsenal FC', crest_url: null },
    away_team: { id: 26, name: 'Chelsea FC', crest_url: null },
    scheduled_at: '2026-12-03T20:00:00Z',
    status: 'TIMED',
    venue: null,
    score: { home: null, away: null },
    ...overrides,
  }
}
