import type { MatchTab, Selection } from '@/types/football'
import type { PeriodFilter } from '@/utils/datetime'

export type VenueFilter = 'all' | 'home' | 'away'

export type HubRoute = {
  championshipCode: string | null
  teamId: number | null
  view: MatchTab
  period: PeriodFilter
  venue: VenueFilter
}

export type HubParseResult = {
  route: HubRoute
  dirty: boolean
}

const CHAMPIONSHIP_CODE = /^[A-Z0-9]{1,16}$/

export function emptyHubRoute(): HubRoute {
  return {
    championshipCode: null,
    teamId: null,
    view: 'fixtures',
    period: 'all',
    venue: 'all',
  }
}

export function parseHubSearch(search: string): HubParseResult {
  const params = new URLSearchParams(search.startsWith('?') ? search.slice(1) : search)
  let dirty = false
  const route = emptyHubRoute()

  const championshipRaw = params.get('championship')
  if (championshipRaw !== null && championshipRaw.trim() !== '') {
    const code = championshipRaw.trim().toUpperCase()
    if (CHAMPIONSHIP_CODE.test(code)) {
      route.championshipCode = code
      if (code !== championshipRaw) {
        dirty = true
      }
    } else {
      dirty = true
    }
  }

  const teamRaw = params.get('team')
  if (teamRaw !== null && teamRaw.trim() !== '') {
    const teamId = Number.parseInt(teamRaw, 10)
    if (String(teamId) === teamRaw.trim() && Number.isInteger(teamId) && teamId > 0) {
      route.teamId = teamId
    } else {
      dirty = true
    }
  }

  if (route.teamId !== null && route.championshipCode !== null) {
    route.championshipCode = null
    dirty = true
  }

  const viewRaw = params.get('view')
  if (viewRaw === null || viewRaw === '') {
    route.view = 'fixtures'
  } else if (viewRaw === 'fixtures' || viewRaw === 'results') {
    route.view = viewRaw
  } else {
    route.view = 'fixtures'
    dirty = true
  }

  const periodRaw = params.get('period')
  if (periodRaw === null || periodRaw === '' || periodRaw === 'all') {
    route.period = 'all'
  } else if (periodRaw === 'today') {
    route.period = 'today'
  } else if (periodRaw === '7d' || periodRaw === 'week') {
    route.period = 'week'
    if (periodRaw === 'week') {
      dirty = true
    }
  } else {
    route.period = 'all'
    dirty = true
  }

  const venueRaw = params.get('venue')
  if (route.teamId === null) {
    route.venue = 'all'
    if (venueRaw !== null && venueRaw !== '') {
      dirty = true
    }
  } else if (venueRaw === null || venueRaw === '' || venueRaw === 'all') {
    route.venue = 'all'
  } else if (venueRaw === 'home' || venueRaw === 'away') {
    route.venue = venueRaw
  } else {
    route.venue = 'all'
    dirty = true
  }

  if (serializeHubRoute(route) !== normalizeSearch(search)) {
    dirty = true
  }

  return { route, dirty }
}

export function serializeHubRoute(route: HubRoute): string {
  const params = new URLSearchParams()

  if (route.teamId !== null) {
    params.set('team', String(route.teamId))
  } else if (route.championshipCode !== null) {
    params.set('championship', route.championshipCode)
  }

  if (route.view !== 'fixtures') {
    params.set('view', route.view)
  }

  if (route.period === 'today') {
    params.set('period', 'today')
  } else if (route.period === 'week') {
    params.set('period', '7d')
  }

  if (route.teamId !== null && route.venue !== 'all') {
    params.set('venue', route.venue)
  }

  const query = params.toString()

  return query === '' ? '' : `?${query}`
}

export function hubRouteFromUi(
  selection: Selection | null,
  view: MatchTab,
  period: PeriodFilter,
  venue: VenueFilter,
): HubRoute {
  if (selection?.kind === 'team') {
    return {
      championshipCode: null,
      teamId: selection.team.id,
      view,
      period,
      venue,
    }
  }

  if (selection?.kind === 'championship') {
    return {
      championshipCode: selection.championship.code,
      teamId: null,
      view,
      period,
      venue: 'all',
    }
  }

  return {
    ...emptyHubRoute(),
    view,
    period,
  }
}

export function hubRoutesEqual(left: HubRoute, right: HubRoute): boolean {
  return serializeHubRoute(left) === serializeHubRoute(right)
}

function normalizeSearch(search: string): string {
  if (search === '' || search === '?') {
    return ''
  }

  return search.startsWith('?') ? search : `?${search}`
}
