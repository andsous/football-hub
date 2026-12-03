import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import ErrorState from '@/components/ui/ErrorState.vue'
import EmptyState from '@/components/ui/EmptyState.vue'

describe('availability states', () => {
  it('shows a retry action for HTTP 503', async () => {
    const wrapper = mount(ErrorState, {
      props: { message: 'Os dados estão temporariamente indisponíveis.' },
    })
    expect(wrapper.get('[role="alert"]').text()).toContain('indisponíveis')
    await wrapper.get('button').trigger('click')
    expect(wrapper.emitted('retry')).toHaveLength(1)
  })

  it('shows a valid empty collection without treating it as an error', () => {
    const wrapper = mount(EmptyState, {
      props: {
        title: 'Nenhuma partida programada',
        description:
          'Não há próximas partidas disponíveis para esta seleção na janela sincronizada.',
        actionLabel: 'Consultar resultados recentes',
      },
    })
    expect(wrapper.find('[role="alert"]').exists()).toBe(false)
    expect(wrapper.text()).toContain('Nenhuma partida programada')
  })
})
