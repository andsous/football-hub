import { onMounted, onUnmounted } from 'vue'
import { parseHubSearch, serializeHubRoute, type HubRoute } from '@/navigation/hubRoute'

export function useHubNavigation(onPop: (route: HubRoute) => void) {
  function write(route: HubRoute, mode: 'push' | 'replace'): void {
    const search = serializeHubRoute(route)
    const url = `${window.location.pathname}${search}${window.location.hash}`
    const current = `${window.location.pathname}${window.location.search}${window.location.hash}`

    if (url === current) {
      return
    }

    if (mode === 'push') {
      window.history.pushState({ footballHub: true }, '', url)
      return
    }

    window.history.replaceState({ footballHub: true }, '', url)
  }

  function read(): ReturnType<typeof parseHubSearch> {
    return parseHubSearch(window.location.search)
  }

  function onPopState(): void {
    onPop(parseHubSearch(window.location.search).route)
  }

  onMounted(() => {
    window.addEventListener('popstate', onPopState)
  })

  onUnmounted(() => {
    window.removeEventListener('popstate', onPopState)
  })

  return { write, read }
}
