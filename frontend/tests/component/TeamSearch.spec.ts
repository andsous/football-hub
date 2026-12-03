import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TeamSearch from '@/components/football/TeamSearch.vue'
import type { Team } from '@/types/football'

const arsenal: Team = { id: 25, name: 'Arsenal FC', short_name: 'Arsenal', crest_url: null }
const united: Team = {
  id: 39,
  name: 'Manchester United FC',
  short_name: 'Man United',
  crest_url: null,
}

function mountSearch(
  props: Partial<{
    query: string
    results: Team[]
    loading: boolean
    empty: boolean
    error: string | null
  }> = {},
) {
  return mount(TeamSearch, {
    props: {
      query: '',
      results: [],
      loading: false,
      empty: false,
      error: null,
      ...props,
    },
    attachTo: document.body,
  })
}

describe('TeamSearch', () => {
  it('debounces partial queries and does not auto-select', async () => {
    vi.useFakeTimers()
    const wrapper = mountSearch()
    const input = wrapper.get('#team-search')

    await input.setValue('Uni')
    expect(wrapper.emitted('query')).toBeUndefined()

    vi.advanceTimersByTime(349)
    expect(wrapper.emitted('query')).toBeUndefined()
    vi.advanceTimersByTime(1)
    expect(wrapper.emitted('query')?.[0]).toEqual(['Uni'])
    expect(wrapper.emitted('select')).toBeUndefined()
    vi.useRealTimers()
    wrapper.unmount()
  })

  it('lists multiple matches and selects only on explicit click', async () => {
    const wrapper = mountSearch({ query: 'United', results: [arsenal, united] })
    await wrapper.get('#team-search').trigger('focus')
    const options = wrapper.findAll('[role="option"]')
    expect(options).toHaveLength(2)
    await options[1]?.trigger('click')
    expect(wrapper.emitted('select')?.[0]).toEqual([united])
    wrapper.unmount()
  })

  it('selects with keyboard arrows and Enter, and closes on Escape', async () => {
    const wrapper = mountSearch({ query: 'United', results: [arsenal, united] })
    const input = wrapper.get('#team-search')
    await input.trigger('focus')
    await input.trigger('keydown', { key: 'ArrowDown' })
    await input.trigger('keydown', { key: 'ArrowDown' })
    await input.trigger('keydown', { key: 'Enter' })
    expect(wrapper.emitted('select')?.[0]).toEqual([united])

    await input.trigger('focus')
    await input.trigger('keydown', { key: 'Escape' })
    expect(wrapper.find('[role="listbox"]').exists()).toBe(false)
    wrapper.unmount()
  })

  it('shows empty and error states', async () => {
    const empty = mountSearch({ query: 'xyz', empty: true })
    await empty.get('#team-search').trigger('focus')
    expect(empty.text()).toContain('Nenhum time corresponde à pesquisa.')
    empty.unmount()

    const failed = mountSearch({ query: 'Ars', error: 'Não foi possível conectar ao servidor.' })
    await failed.get('#team-search').trigger('focus')
    expect(failed.get('[role="alert"]').text()).toContain('conectar')
    failed.unmount()
  })

  it('cancels a pending debounce when a newer query is typed', () => {
    vi.useFakeTimers()
    const wrapper = mountSearch()
    const input = wrapper.get('#team-search')
    void input.setValue('Ar')
    vi.advanceTimersByTime(200)
    void input.setValue('Ars')
    vi.advanceTimersByTime(350)
    expect(wrapper.emitted('query')).toHaveLength(1)
    expect(wrapper.emitted('query')?.[0]).toEqual(['Ars'])
    vi.useRealTimers()
    wrapper.unmount()
  })
})
