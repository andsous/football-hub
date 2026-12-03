import { describe, expect, it } from 'vitest'
import {
  emptyHubRoute,
  hubRouteFromUi,
  parseHubSearch,
  serializeHubRoute,
} from '@/navigation/hubRoute'

describe('hubRoute', () => {
  it('parses a championship code case-insensitively', () => {
    const parsed = parseHubSearch('?championship=pl')
    expect(parsed.route.championshipCode).toBe('PL')
    expect(parsed.dirty).toBe(true)
    expect(serializeHubRoute(parsed.route)).toBe('?championship=PL')
  })

  it('parses a public team identifier', () => {
    const parsed = parseHubSearch('?team=25&view=results')
    expect(parsed.route.teamId).toBe(25)
    expect(parsed.route.view).toBe('results')
    expect(serializeHubRoute(parsed.route)).toBe('?team=25&view=results')
  })

  it('rejects invalid identifiers without inventing a team', () => {
    expect(parseHubSearch('?team=abc').route.teamId).toBeNull()
    expect(parseHubSearch('?team=0').route.teamId).toBeNull()
    expect(parseHubSearch('?team=01').route.teamId).toBeNull()
    expect(parseHubSearch('?championship=***').route.championshipCode).toBeNull()
  })

  it('keeps team when championship and team are both present', () => {
    const parsed = parseHubSearch('?championship=PL&team=12')
    expect(parsed.route.teamId).toBe(12)
    expect(parsed.route.championshipCode).toBeNull()
    expect(parsed.dirty).toBe(true)
    expect(serializeHubRoute(parsed.route)).toBe('?team=12')
  })

  it('drops venue without a team context', () => {
    const parsed = parseHubSearch('?championship=BSA&venue=away')
    expect(parsed.route.venue).toBe('all')
    expect(serializeHubRoute(parsed.route)).toBe('?championship=BSA')
  })

  it('normalizes unknown view, period and venue', () => {
    const parsed = parseHubSearch('?view=live&period=month&venue=north&team=3')
    expect(parsed.route.view).toBe('fixtures')
    expect(parsed.route.period).toBe('all')
    expect(parsed.route.venue).toBe('all')
    expect(parsed.dirty).toBe(true)
  })

  it('serializes defaults as an empty search', () => {
    expect(serializeHubRoute(emptyHubRoute())).toBe('')
    expect(serializeHubRoute(parseHubSearch('?view=fixtures&period=all').route)).toBe('')
  })

  it('serializes period 7d and venue home deterministically', () => {
    const parsed = parseHubSearch('?team=25&period=week&venue=home')
    expect(parsed.route.period).toBe('week')
    expect(serializeHubRoute(parsed.route)).toBe('?team=25&period=7d&venue=home')
  })

  it('builds a championship route from UI state', () => {
    const route = hubRouteFromUi(
      {
        kind: 'championship',
        championship: {
          id: 1,
          name: 'Premier League',
          code: 'PL',
          country: 'England',
          emblem_url: null,
        },
      },
      'results',
      'today',
      'home',
    )
    expect(serializeHubRoute(route)).toBe('?championship=PL&view=results&period=today')
  })
})
