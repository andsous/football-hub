import { mount } from '@vue/test-utils'
import { defineComponent } from 'vue'
import { describe, expect, it } from 'vitest'
import { useSidebarPreference } from '@/composables/useSidebarPreference'

const Host = defineComponent({
  setup() {
    return useSidebarPreference()
  },
  template:
    '<button type="button" @click="toggle">{{ expanded ? "expanded" : "collapsed" }}</button>',
})

describe('useSidebarPreference', () => {
  it('persists the collapsed preference in localStorage', async () => {
    localStorage.clear()
    const wrapper = mount(Host)
    expect(wrapper.text()).toBe('expanded')
    await wrapper.get('button').trigger('click')
    expect(wrapper.text()).toBe('collapsed')
    expect(localStorage.getItem('football-hub.sidebar-expanded')).toBe('0')
    wrapper.unmount()
  })
})
