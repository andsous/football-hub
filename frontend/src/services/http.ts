import type { ApiResponse, ResponseMeta, Team } from '@/types/football'

export class ApiError extends Error {
  readonly status: number

  constructor(status: number, message: string) {
    super(message)
    this.name = 'ApiError'
    this.status = status
  }
}

export function isAbortError(error: unknown): boolean {
  return (
    (error instanceof DOMException && error.name === 'AbortError') ||
    (error instanceof Error && error.name === 'AbortError')
  )
}

export function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null
}

function isTeamMeta(value: unknown): value is Team {
  return (
    isRecord(value) &&
    typeof value.id === 'number' &&
    typeof value.name === 'string' &&
    (value.short_name === null || typeof value.short_name === 'string') &&
    (value.crest_url === null || typeof value.crest_url === 'string')
  )
}

function isMeta(value: unknown): value is ResponseMeta {
  if (!isRecord(value)) {
    return false
  }

  return (
    typeof value.stale === 'boolean' &&
    (value.source === 'cache' || value.source === 'live' || value.source === 'database') &&
    (value.last_synced_at === null || typeof value.last_synced_at === 'string') &&
    (value.window_from === null ||
      value.window_from === undefined ||
      typeof value.window_from === 'string') &&
    (value.window_to === null ||
      value.window_to === undefined ||
      typeof value.window_to === 'string') &&
    typeof value.complete === 'boolean'
  )
}

function messageForStatus(status: number): string {
  if (status === 404) {
    return 'Recurso não encontrado.'
  }

  if (status === 422) {
    return 'A pesquisa informada é inválida.'
  }

  if (status === 503) {
    return 'Os dados estão temporariamente indisponíveis.'
  }

  if (status === 0) {
    return 'Não foi possível conectar ao servidor.'
  }

  return 'Não foi possível carregar as informações.'
}

export async function getJson(
  path: string,
  options: { signal?: AbortSignal; params?: Record<string, string> } = {},
): Promise<ApiResponse<unknown[]>> {
  const url = options.params ? `${path}?${new URLSearchParams(options.params).toString()}` : path

  let response: Response

  try {
    response = await fetch(url, {
      method: 'GET',
      headers: { Accept: 'application/json' },
      signal: options.signal,
    })
  } catch (error) {
    if (isAbortError(error)) {
      throw error
    }

    throw new ApiError(0, messageForStatus(0))
  }

  let payload: unknown = null

  const contentType = response.headers.get('content-type') ?? ''
  if (contentType.includes('application/json')) {
    try {
      payload = await response.json()
    } catch {
      throw new ApiError(response.status, 'A resposta do servidor é inválida.')
    }
  }

  if (!response.ok) {
    throw new ApiError(response.status, messageForStatus(response.status))
  }

  if (!isRecord(payload) || !Array.isArray(payload.data) || !isMeta(payload.meta)) {
    throw new ApiError(response.status, 'A resposta do servidor é inesperada.')
  }

  const team = 'team' in payload.meta && isTeamMeta(payload.meta.team) ? payload.meta.team : null

  return {
    data: payload.data,
    meta: {
      stale: payload.meta.stale,
      source: payload.meta.source,
      last_synced_at: payload.meta.last_synced_at,
      window_from: payload.meta.window_from ?? null,
      window_to: payload.meta.window_to ?? null,
      complete: payload.meta.complete,
      ...(team !== null ? { team } : {}),
    },
  }
}
