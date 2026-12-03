import { flushPromises, mount } from '@vue/test-utils'
import { defineComponent } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import { ApiError } from '@/services/http'
import { useFootballHub } from '@/composables/useFootballHub'
import type { Championship, FootballMatch } from '@/types/football'

const pl: Championship = {
  id: 2,
  name: 'Premier League',
  code: 'PL',
  country: 'England',
  emblem_url: null,
}
const bsa: Championship = {
  id: 1,
  name: 'Campeonato Brasileiro Série A',
  code: 'BSA',
  country: 'Brazil',
  emblem_url: null,
}

const meta = {
  stale: false,
  source: 'live' as const,
  last_synced_at: '2026-12-03T15:00:00Z',
  window_from: '2026-11-03',
  window_to: '2027-01-02',
  complete: true,
}

function delayed<T>(
  value: T,
  ms: number,
  signal?: AbortSignal,
): Promise<{ data: T; meta: typeof meta }> {
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => resolve({ data: value, meta }), ms)
    signal?.addEventListener('abort', () => {
      clearTimeout(timer)
      reject(new DOMException('Aborted', 'AbortError'))
    })
  })
}

vi.mock('@/services/footballApi', () => ({
  footballApi: {
    championships: vi.fn(),
    championshipFixtures: vi.fn(),
    championshipResults: vi.fn(),
    teamFixtures: vi.fn(),
    teamResults: vi.fn(),
    searchTeams: vi.fn(),
  },
}))

import { footballApi } from '@/services/footballApi'

const Host = defineComponent({
  setup() {
    return useFootballHub()
  },
  template: '<div />',
})

describe('useFootballHub concurrency', () => {
  it('keeps the latest championship selection when an older response arrives later', async () => {
    vi.mocked(footballApi.championshipFixtures).mockImplementation((id, signal) => {
      const match: FootballMatch = {
        id,
        championship: id === 2 ? pl : bsa,
        home_team: { id: 1, name: 'Home', crest_url: null },
        away_team: { id: 2, name: 'Away', crest_url: null },
        scheduled_at: '2026-12-04T20:00:00Z',
        status: 'TIMED',
        venue: null,
        score: { home: null, away: null },
      }
      return delayed([match], id === 2 ? 40 : 5, signal)
    })

    const wrapper = mount(Host)
    const first = wrapper.vm.selectChampionship(pl)
    const second = wrapper.vm.selectChampionship(bsa)
    await Promise.allSettled([first, second])
    await flushPromises()

    expect(
      wrapper.vm.selection?.kind === 'championship' && wrapper.vm.selection.championship.code,
    ).toBe('BSA')
    expect(wrapper.vm.matches[0]?.id).toBe(1)
    expect(wrapper.vm.matchesState).toBe('success')
    wrapper.unmount()
  })

  it('does not surface AbortError as a user-facing failure', async () => {
    vi.mocked(footballApi.searchTeams).mockImplementation((_q, signal) => delayed([], 50, signal))
    const wrapper = mount(Host)
    const pending = wrapper.vm.searchTeams('Ars')
    await wrapper.vm.searchTeams('United')
    await Promise.allSettled([pending])
    await flushPromises()
    expect(wrapper.vm.searchError).toBeNull()
    expect(wrapper.vm.searchState).not.toBe('error')
    wrapper.unmount()
  })

  it('maps HTTP 503 to an error state and recovers on retry', async () => {
    vi.mocked(footballApi.championshipFixtures)
      .mockRejectedValueOnce(new ApiError(503, 'Os dados estão temporariamente indisponíveis.'))
      .mockResolvedValueOnce({
        data: [],
        meta,
      })

    const wrapper = mount(Host)
    await wrapper.vm.selectChampionship(pl)
    expect(wrapper.vm.matchesState).toBe('error')
    expect(wrapper.vm.matchesError).toContain('indisponíveis')

    await wrapper.vm.loadMatches()
    expect(wrapper.vm.matchesState).toBe('empty')
    expect(wrapper.vm.matchesError).toBeNull()
    wrapper.unmount()
  })

  it('maps HTTP 404 for a missing team', async () => {
    vi.mocked(footballApi.teamResults).mockRejectedValueOnce(
      new ApiError(404, 'Recurso não encontrado.'),
    )
    const wrapper = mount(Host)
    wrapper.vm.tab = 'results'
    await wrapper.vm.selectTeamById(999)
    expect(wrapper.vm.matchesState).toBe('error')
    expect(wrapper.vm.matchesError).toContain('não está no catálogo')
    wrapper.unmount()
  })
})
