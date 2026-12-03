import { computed, onUnmounted, ref } from 'vue'
import { footballApi } from '@/services/footballApi'
import { ApiError, isAbortError } from '@/services/http'
import type {
  Championship,
  FootballMatch,
  MatchSide,
  MatchTab,
  ResponseMeta,
  Selection,
  Team,
} from '@/types/football'

type LoadState = 'idle' | 'loading' | 'success' | 'empty' | 'error'

function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    return error.message
  }

  return 'Não foi possível carregar as informações.'
}

export function useFootballHub() {
  const championships = ref<Championship[]>([])
  const championshipsMeta = ref<ResponseMeta | null>(null)
  const championshipsState = ref<LoadState>('idle')
  const championshipsError = ref<string | null>(null)

  const selection = ref<Selection | null>(null)
  const lastChampionship = ref<Championship | null>(null)
  const tab = ref<MatchTab>('fixtures')

  const matches = ref<FootballMatch[]>([])
  const matchesMeta = ref<ResponseMeta | null>(null)
  const matchesState = ref<LoadState>('idle')
  const matchesError = ref<string | null>(null)

  const searchQuery = ref('')
  const searchResults = ref<Team[]>([])
  const searchMeta = ref<ResponseMeta | null>(null)
  const searchState = ref<LoadState>('idle')
  const searchError = ref<string | null>(null)

  let championshipsController: AbortController | null = null
  let matchesController: AbortController | null = null
  let searchController: AbortController | null = null

  const selectedChampionshipId = computed(() =>
    selection.value?.kind === 'championship' ? selection.value.championship.id : null,
  )

  const selectedTeamId = computed(() =>
    selection.value?.kind === 'team' ? selection.value.team.id : null,
  )

  function replaceController(current: AbortController | null): AbortController {
    current?.abort()
    return new AbortController()
  }

  async function loadChampionships(): Promise<void> {
    championshipsController = replaceController(championshipsController)
    const { signal } = championshipsController

    championshipsState.value = 'loading'
    championshipsError.value = null

    try {
      const response = await footballApi.championships(signal)
      if (signal.aborted) {
        return
      }

      championships.value = response.data
      championshipsMeta.value = response.meta
      championshipsState.value = response.data.length === 0 ? 'empty' : 'success'
    } catch (error) {
      if (isAbortError(error) || signal.aborted) {
        return
      }

      championshipsError.value = errorMessage(error)
      championshipsState.value = 'error'
    }
  }

  async function loadMatches(options: { retain?: boolean } = {}): Promise<void> {
    const current = selection.value
    if (current === null) {
      matches.value = []
      matchesMeta.value = null
      matchesState.value = 'idle'
      matchesError.value = null
      return
    }

    if (matchesState.value === 'loading' && options.retain) {
      return
    }

    matchesController = replaceController(matchesController)
    const { signal } = matchesController
    const currentTab = tab.value

    matchesState.value = 'loading'
    matchesError.value = null
    if (!options.retain) {
      matches.value = []
    }

    try {
      const response =
        current.kind === 'championship'
          ? currentTab === 'fixtures'
            ? await footballApi.championshipFixtures(current.championship.id, signal)
            : await footballApi.championshipResults(current.championship.id, signal)
          : currentTab === 'fixtures'
            ? await footballApi.teamFixtures(current.team.id, signal)
            : await footballApi.teamResults(current.team.id, signal)

      if (signal.aborted) {
        return
      }

      matches.value = response.data
      matchesMeta.value = response.meta
      matchesState.value = response.data.length === 0 ? 'empty' : 'success'

      if (
        current.kind === 'team' &&
        response.meta.team !== undefined &&
        response.meta.team !== null
      ) {
        selection.value = { kind: 'team', team: response.meta.team }
      }
    } catch (error) {
      if (isAbortError(error) || signal.aborted) {
        return
      }

      matchesError.value =
        current.kind === 'team' && error instanceof ApiError && error.status === 404
          ? 'Este time não está no catálogo de competições suportadas.'
          : errorMessage(error)
      matchesState.value = 'error'
    }
  }

  async function selectChampionship(championship: Championship): Promise<void> {
    searchController?.abort()
    lastChampionship.value = championship
    selection.value = { kind: 'championship', championship }
    searchQuery.value = ''
    searchResults.value = []
    searchMeta.value = null
    searchState.value = 'idle'
    searchError.value = null
    await loadMatches()
  }

  async function selectTeam(team: Team): Promise<void> {
    selection.value = { kind: 'team', team }
    searchResults.value = []
    searchState.value = 'idle'
    searchError.value = null
    await loadMatches()
  }

  async function selectTeamById(id: number): Promise<void> {
    await selectTeam({
      id,
      name: '',
      short_name: null,
      crest_url: null,
    })
  }

  function clearSelection(): void {
    matchesController?.abort()
    selection.value = null
    matches.value = []
    matchesMeta.value = null
    matchesState.value = 'idle'
    matchesError.value = null
  }

  async function selectMatchSide(side: MatchSide): Promise<void> {
    await selectTeam({
      id: side.id,
      name: side.name,
      short_name: null,
      crest_url: side.crest_url,
    })
  }

  async function returnToChampionships(): Promise<void> {
    const fallback = lastChampionship.value ?? championships.value[0]
    if (fallback === undefined) {
      selection.value = null
      matches.value = []
      matchesState.value = 'idle'
      return
    }

    await selectChampionship(fallback)
  }

  async function setTab(next: MatchTab): Promise<void> {
    if (tab.value === next) {
      return
    }

    tab.value = next
    await loadMatches()
  }

  async function searchTeams(query: string): Promise<void> {
    const trimmed = query.trim()
    searchQuery.value = query

    if (trimmed.length === 0) {
      searchController?.abort()
      searchResults.value = []
      searchMeta.value = null
      searchState.value = 'idle'
      searchError.value = null
      return
    }

    searchController = replaceController(searchController)
    const { signal } = searchController
    searchState.value = 'loading'
    searchError.value = null

    try {
      const response = await footballApi.searchTeams(trimmed, signal)
      if (signal.aborted) {
        return
      }

      searchResults.value = response.data
      searchMeta.value = response.meta
      searchState.value = response.data.length === 0 ? 'empty' : 'success'
    } catch (error) {
      if (isAbortError(error) || signal.aborted) {
        return
      }

      searchError.value = errorMessage(error)
      searchState.value = 'error'
    }
  }

  onUnmounted(() => {
    championshipsController?.abort()
    matchesController?.abort()
    searchController?.abort()
  })

  return {
    championships,
    championshipsMeta,
    championshipsState,
    championshipsError,
    selection,
    lastChampionship,
    selectedChampionshipId,
    selectedTeamId,
    tab,
    matches,
    matchesMeta,
    matchesState,
    matchesError,
    searchQuery,
    searchResults,
    searchMeta,
    searchState,
    searchError,
    loadChampionships,
    loadMatches,
    selectChampionship,
    selectTeam,
    selectTeamById,
    selectMatchSide,
    clearSelection,
    returnToChampionships,
    setTab,
    searchTeams,
  }
}
