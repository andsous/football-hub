import { onMounted, ref, watch } from 'vue'

const STORAGE_KEY = 'football-hub.sidebar-expanded'

function readPreference(): boolean {
  try {
    const value = window.localStorage.getItem(STORAGE_KEY)
    if (value === '0') {
      return false
    }
    if (value === '1') {
      return true
    }
  } catch {
    return true
  }

  return true
}

export function useSidebarPreference() {
  const expanded = ref(true)
  let persist = false

  onMounted(() => {
    expanded.value = readPreference()
    persist = true
  })

  watch(expanded, (value) => {
    if (!persist) {
      return
    }

    try {
      window.localStorage.setItem(STORAGE_KEY, value ? '1' : '0')
    } catch {
      // Storage may be unavailable.
    }
  })

  function toggle(): void {
    expanded.value = !expanded.value
  }

  return { expanded, toggle }
}
