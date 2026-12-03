import type { FootballMatch, MatchTab } from '@/types/football'
import { matchInPeriod, type PeriodFilter } from '@/utils/datetime'
import type { VenueFilter } from '@/navigation/hubRoute'

export function matchInVenue(
  match: FootballMatch,
  teamId: number | null,
  venue: VenueFilter,
): boolean {
  if (venue === 'all' || teamId === null) {
    return true
  }

  if (venue === 'home') {
    return match.home_team.id === teamId
  }

  return match.away_team.id === teamId
}

export function matchPassesFilters(
  match: FootballMatch,
  options: {
    period: PeriodFilter
    direction: 'future' | 'past'
    venue: VenueFilter
    teamId: number | null
  },
): boolean {
  return (
    matchInPeriod(match.scheduled_at, options.period, options.direction) &&
    matchInVenue(match, options.teamId, options.venue)
  )
}

export function featuredFixture(matches: FootballMatch[], tab: MatchTab): FootballMatch | null {
  if (tab !== 'fixtures' || matches.length === 0) {
    return null
  }

  return matches[0] ?? null
}

export function listedWithoutFeatured(
  matches: FootballMatch[],
  featured: FootballMatch | null,
): FootballMatch[] {
  if (featured === null) {
    return matches
  }

  return matches.filter((match) => match.id !== featured.id)
}
