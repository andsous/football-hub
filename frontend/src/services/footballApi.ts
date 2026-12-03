import type {
  ApiResponse,
  Championship,
  FootballMatch,
  MatchScore,
  MatchSide,
  Team,
} from '@/types/football'
import { ApiError, getJson, isRecord } from '@/services/http'

function isNullableString(value: unknown): value is string | null {
  return value === null || typeof value === 'string'
}

function isChampionship(value: unknown): value is Championship {
  return (
    isRecord(value) &&
    typeof value.id === 'number' &&
    typeof value.name === 'string' &&
    typeof value.code === 'string' &&
    isNullableString(value.country) &&
    isNullableString(value.emblem_url)
  )
}

function isTeam(value: unknown): value is Team {
  return (
    isRecord(value) &&
    typeof value.id === 'number' &&
    typeof value.name === 'string' &&
    isNullableString(value.short_name) &&
    isNullableString(value.crest_url)
  )
}

function isMatchSide(value: unknown): value is MatchSide {
  return (
    isRecord(value) &&
    typeof value.id === 'number' &&
    typeof value.name === 'string' &&
    isNullableString(value.crest_url)
  )
}

function isScore(value: unknown): value is MatchScore {
  return (
    isRecord(value) &&
    (value.home === null || typeof value.home === 'number') &&
    (value.away === null || typeof value.away === 'number')
  )
}

function isMatch(value: unknown): value is FootballMatch {
  return (
    isRecord(value) &&
    typeof value.id === 'number' &&
    isRecord(value.championship) &&
    typeof value.championship.id === 'number' &&
    typeof value.championship.name === 'string' &&
    typeof value.championship.code === 'string' &&
    isMatchSide(value.home_team) &&
    isMatchSide(value.away_team) &&
    typeof value.scheduled_at === 'string' &&
    typeof value.status === 'string' &&
    isNullableString(value.venue) &&
    isScore(value.score)
  )
}

function parseList<T>(items: unknown[], guard: (value: unknown) => value is T, label: string): T[] {
  if (!items.every(guard)) {
    throw new ApiError(200, `A lista de ${label} é incompatível com o contrato da API.`)
  }

  return items
}

export const footballApi = {
  championships(signal?: AbortSignal): Promise<ApiResponse<Championship[]>> {
    return getJson('/api/championships', { signal }).then((response) => ({
      ...response,
      data: parseList(response.data, isChampionship, 'campeonatos'),
    }))
  },

  championshipFixtures(id: number, signal?: AbortSignal): Promise<ApiResponse<FootballMatch[]>> {
    return getJson(`/api/championships/${id}/fixtures`, { signal }).then((response) => ({
      ...response,
      data: parseList(response.data, isMatch, 'partidas'),
    }))
  },

  championshipResults(id: number, signal?: AbortSignal): Promise<ApiResponse<FootballMatch[]>> {
    return getJson(`/api/championships/${id}/results`, { signal }).then((response) => ({
      ...response,
      data: parseList(response.data, isMatch, 'partidas'),
    }))
  },

  searchTeams(query: string, signal?: AbortSignal): Promise<ApiResponse<Team[]>> {
    return getJson('/api/teams/search', { signal, params: { q: query } }).then((response) => ({
      ...response,
      data: parseList(response.data, isTeam, 'times'),
    }))
  },

  teamFixtures(id: number, signal?: AbortSignal): Promise<ApiResponse<FootballMatch[]>> {
    return getJson(`/api/teams/${id}/fixtures`, { signal }).then((response) => ({
      ...response,
      data: parseList(response.data, isMatch, 'partidas'),
    }))
  },

  teamResults(id: number, signal?: AbortSignal): Promise<ApiResponse<FootballMatch[]>> {
    return getJson(`/api/teams/${id}/results`, { signal }).then((response) => ({
      ...response,
      data: parseList(response.data, isMatch, 'partidas'),
    }))
  },
}
