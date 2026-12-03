import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AvailabilityNotice from '@/components/football/AvailabilityNotice.vue'
import type { ResponseMeta } from '@/types/football'

const base: ResponseMeta = {
  stale: false,
  source: 'cache',
  last_synced_at: '2026-12-03T15:00:00Z',
  window_from: '2026-11-03',
  window_to: '2027-01-02',
  complete: true,
}

describe('AvailabilityNotice', () => {
  it('explains stale data without hiding the collection', () => {
    const wrapper = mount(AvailabilityNotice, {
      props: {
        meta: { ...base, stale: true, source: 'database' },
        resourceLabel: 'as partidas desta seleção',
      },
    })
    expect(wrapper.get('[role="status"]').text()).toContain('Dados desatualizados')
  })

  it('explains incomplete catalog coverage', () => {
    const wrapper = mount(AvailabilityNotice, {
      props: {
        meta: { ...base, complete: false },
        resourceLabel: 'o catálogo de times',
        incompleteMessage:
          'Cobertura incompleta: parte do catálogo de times pode estar indisponível.',
      },
    })
    expect(wrapper.text()).toContain('Cobertura incompleta')
  })
})
