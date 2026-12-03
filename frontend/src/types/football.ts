export type DataSource = 'cache' | 'live' | 'database'

export type Championship = {
  id: number
  name: string
  code: string
  country: string | null
  emblem_url: string | null
}

export type Team = {
  id: number
  name: string
  short_name: string | null
  crest_url: string | null
}

export type MatchSide = {
  id: number
  name: string
  crest_url: string | null
}

export type MatchScore = {
  home: number | null
  away: number | null
}

export type FootballMatch = {
  id: number
  championship: {
    id: number
    name: string
    code: string
  }
  home_team: MatchSide
  away_team: MatchSide
  scheduled_at: string
  status: string
  venue: string | null
  score: MatchScore
}

export type ResponseMeta = {
  stale: boolean
  source: DataSource
  last_synced_at: string | null
  window_from: string | null
  window_to: string | null
  complete: boolean
  team?: Team | null
}

export type ApiResponse<T> = {
  data: T
  meta: ResponseMeta
}

export type MatchTab = 'fixtures' | 'results'

export type Selection =
  { kind: 'championship'; championship: Championship } | { kind: 'team'; team: Team }
