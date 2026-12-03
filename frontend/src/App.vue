<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import AvailabilityNotice from '@/components/football/AvailabilityNotice.vue'
import FootballContext from '@/components/football/FootballContext.vue'
import MatchList from '@/components/football/MatchList.vue'
import MatchPeriodFilters from '@/components/football/MatchPeriodFilters.vue'
import MatchTabs from '@/components/football/MatchTabs.vue'
import NextMatchHighlight from '@/components/football/NextMatchHighlight.vue'
import TeamSearch from '@/components/football/TeamSearch.vue'
import MatchVenueFilters from '@/components/football/MatchVenueFilters.vue'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import ErrorState from '@/components/ui/ErrorState.vue'
import MatchSkeleton from '@/components/ui/MatchSkeleton.vue'
import { useFootballHub } from '@/composables/useFootballHub'
import { useHubNavigation } from '@/composables/useHubNavigation'
import { useSidebarPreference } from '@/composables/useSidebarPreference'
import { hubRouteFromUi, type HubRoute, type VenueFilter } from '@/navigation/hubRoute'
import { matchPassesFilters } from '@/utils/matchFilters'
import { formatSyncedAt, formatWindowDate, type PeriodFilter } from '@/utils/datetime'
import type { MatchTab } from '@/types/football'

const {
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
} = useFootballHub()

const { expanded: sidebarExpanded, toggle: toggleSidebar } = useSidebarPreference()
const menuOpen = ref(false)
const periodFilter = ref<PeriodFilter>('all')
const venueFilter = ref<VenueFilter>('all')
const contextError = ref<string | null>(null)
const applyingRoute = ref(false)

const sidebarSelectedId = computed(
  () => selectedChampionshipId.value ?? lastChampionship.value?.id ?? null,
)

const filteredMatches = computed(() =>
  matches.value.filter((match) =>
    matchPassesFilters(match, {
      period: periodFilter.value,
      direction: tab.value === 'fixtures' ? 'future' : 'past',
      venue: selection.value?.kind === 'team' ? venueFilter.value : 'all',
      teamId: selectedTeamId.value,
    }),
  ),
)

const filtersActive = computed(
  () =>
    periodFilter.value !== 'all' ||
    (selection.value?.kind === 'team' && venueFilter.value !== 'all'),
)

const featuredMatch = computed(() => {
  if (tab.value !== 'fixtures' || filteredMatches.value.length === 0) {
    return null
  }

  return filteredMatches.value[0]
})

const listedMatches = computed(() => {
  const featuredId = featuredMatch.value?.id
  if (featuredId === undefined) {
    return filteredMatches.value
  }

  return filteredMatches.value.filter((match) => match.id !== featuredId)
})

const collectionNoun = computed(() =>
  tab.value === 'fixtures' ? 'partidas programadas' : 'resultados disponíveis',
)

const contextSummary = computed(() => {
  const total = matches.value.length
  const visible = filteredMatches.value.length

  if (matchesState.value !== 'success' && matchesState.value !== 'empty') {
    return null
  }

  if (total === 0) {
    return tab.value === 'fixtures' ? 'Nenhuma partida programada' : 'Nenhum resultado disponível'
  }

  if (filtersActive.value && visible !== total) {
    return `Exibindo ${visible} de ${total} ${collectionNoun.value}`
  }

  return `${total} ${collectionNoun.value}`
})

const windowLabel = computed(() => {
  if (!matchesMeta.value?.window_from || !matchesMeta.value.window_to) {
    return ''
  }

  return ` Período consultado: ${formatWindowDate(matchesMeta.value.window_from)} a ${formatWindowDate(matchesMeta.value.window_to)}.`
})

const emptyTitle = computed(() => {
  if (matches.value.length > 0 && filteredMatches.value.length === 0) {
    return 'Nenhuma partida com estes filtros'
  }

  return tab.value === 'fixtures' ? 'Nenhuma partida programada' : 'Nenhum resultado recente'
})

const emptyDescription = computed(() => {
  if (matches.value.length > 0 && filteredMatches.value.length === 0) {
    return 'Há partidas nesta coleção, mas nenhuma corresponde aos filtros locais selecionados.'
  }

  if (tab.value === 'fixtures') {
    return `Não há próximas partidas disponíveis para esta seleção na janela sincronizada.${windowLabel.value}`
  }

  return `Não há resultados finalizados para esta seleção na janela sincronizada.${windowLabel.value}`
})

const emptyAction = computed(() => {
  if (matches.value.length > 0 && filteredMatches.value.length === 0) {
    return 'Limpar filtros'
  }

  return tab.value === 'fixtures' ? 'Consultar resultados recentes' : 'Consultar próximas partidas'
})

const showSearchAvailability = computed(
  () => searchState.value === 'success' || searchState.value === 'empty',
)

const matchesSyncedLabel = computed(() => {
  if (!matchesMeta.value?.last_synced_at) {
    return null
  }

  return formatSyncedAt(matchesMeta.value.last_synced_at)
})

const showFilteredEmpty = computed(
  () =>
    matchesState.value === 'success' &&
    matches.value.length > 0 &&
    filteredMatches.value.length === 0,
)

const showMatchList = computed(
  () => matchesState.value === 'success' && filteredMatches.value.length > 0,
)

function currentRoute(): HubRoute {
  return hubRouteFromUi(selection.value, tab.value, periodFilter.value, venueFilter.value)
}

function syncUrl(mode: 'push' | 'replace'): void {
  navigation.write(currentRoute(), mode)
}

const navigation = useHubNavigation((route) => {
  void applyRoute(route, 'none')
})

async function applyRoute(route: HubRoute, historyMode: 'none' | 'replace'): Promise<void> {
  const previousView = tab.value
  applyingRoute.value = true
  tab.value = route.view
  periodFilter.value = route.period
  venueFilter.value = route.teamId !== null ? route.venue : 'all'

  try {
    if (route.teamId !== null) {
      const sameTeam = selection.value?.kind === 'team' && selection.value.team.id === route.teamId
      if (!sameTeam) {
        await selectTeamById(route.teamId)
      } else if (previousView !== route.view) {
        await loadMatches()
      }

      if (matchesState.value === 'error') {
        contextError.value =
          matchesError.value ?? 'Este time não está no catálogo de competições suportadas.'
        clearSelection()
        const fallback = lastChampionship.value ?? championships.value[0]
        if (fallback !== undefined) {
          await selectChampionship(fallback)
        }
      } else {
        contextError.value = null
      }
    } else if (route.championshipCode !== null) {
      const found = championships.value.find(
        (championship) => championship.code === route.championshipCode,
      )
      if (found === undefined) {
        contextError.value = 'Campeonato não encontrado nas competições disponíveis.'
        const fallback = championships.value[0]
        if (fallback !== undefined) {
          await selectChampionship(fallback)
        } else {
          clearSelection()
        }
      } else {
        contextError.value = null
        const same =
          selection.value?.kind === 'championship' && selection.value.championship.id === found.id
        if (same) {
          if (previousView !== route.view) {
            await loadMatches()
          }
        } else {
          await selectChampionship(found)
        }
      }
    } else {
      contextError.value = null
      const fallback = lastChampionship.value ?? championships.value[0]
      if (fallback !== undefined) {
        await selectChampionship(fallback)
      } else {
        clearSelection()
      }
    }

    if (historyMode === 'replace') {
      syncUrl('replace')
    }
  } finally {
    applyingRoute.value = false
  }
}

function onTabChange(value: MatchTab): void {
  void (async () => {
    await setTab(value)
    if (!applyingRoute.value) {
      syncUrl('push')
    }
  })()
}

function onEmptyAction(): void {
  if (matches.value.length > 0 && filteredMatches.value.length === 0) {
    periodFilter.value = 'all'
    venueFilter.value = 'all'
    if (!applyingRoute.value) {
      syncUrl('push')
    }
    return
  }

  void (async () => {
    await setTab(tab.value === 'fixtures' ? 'results' : 'fixtures')
    if (!applyingRoute.value) {
      syncUrl('push')
    }
  })()
}

function onPeriodChange(value: PeriodFilter): void {
  periodFilter.value = value
  if (!applyingRoute.value) {
    syncUrl('push')
  }
}

function onVenueChange(value: VenueFilter): void {
  venueFilter.value = value
  if (!applyingRoute.value) {
    syncUrl('push')
  }
}

const drawer = ref<HTMLDialogElement | null>(null)

function closeMenu(): void {
  menuOpen.value = false
}

watch(menuOpen, async (open) => {
  await nextTick()
  const dialog = drawer.value
  if (dialog === null) {
    return
  }

  if (open && !dialog.open) {
    dialog.showModal()
    return
  }

  if (!open && dialog.open) {
    dialog.close()
  }
})

function onHome(): void {
  closeMenu()
  void (async () => {
    applyingRoute.value = true
    periodFilter.value = 'all'
    venueFilter.value = 'all'
    await returnToChampionships()
    contextError.value = null
    applyingRoute.value = false
    syncUrl('push')
  })()
}

function onSelectChampionship(championship: Parameters<typeof selectChampionship>[0]): void {
  closeMenu()
  void (async () => {
    applyingRoute.value = true
    periodFilter.value = 'all'
    venueFilter.value = 'all'
    await selectChampionship(championship)
    contextError.value = null
    applyingRoute.value = false
    syncUrl('push')
  })()
}

function onSelectTeam(team: Parameters<typeof selectTeam>[0]): void {
  closeMenu()
  void (async () => {
    applyingRoute.value = true
    venueFilter.value = 'all'
    await selectTeam(team)
    contextError.value = null
    applyingRoute.value = false
    syncUrl('push')
  })()
}

function onSelectMatchSide(side: Parameters<typeof selectMatchSide>[0]): void {
  void (async () => {
    applyingRoute.value = true
    venueFilter.value = 'all'
    await selectMatchSide(side)
    contextError.value = null
    applyingRoute.value = false
    syncUrl('push')
  })()
}

function onRefresh(): void {
  void loadMatches({ retain: true })
}

onMounted(() => {
  void (async () => {
    const parsed = navigation.read()
    if (parsed.dirty) {
      navigation.write(parsed.route, 'replace')
    }

    await loadChampionships()
    await applyRoute(parsed.route, 'replace')
  })()
})
</script>

<template>
  <div
    class="min-h-screen bg-canvas p-3 text-ink lg:grid lg:min-h-screen lg:gap-4 lg:p-4"
    :class="
      sidebarExpanded ? 'lg:grid-cols-[260px_minmax(0,1fr)]' : 'lg:grid-cols-[84px_minmax(0,1fr)]'
    "
    style="transition: grid-template-columns 200ms ease"
  >
    <dialog
      id="mobile-sidebar"
      ref="drawer"
      class="m-0 h-full max-h-none w-full max-w-none bg-transparent p-3 lg:hidden"
      aria-labelledby="nav-menu-button"
      @click.self="closeMenu"
      @close="menuOpen = false"
    >
      <div class="h-full w-[min(260px,calc(100vw-1.5rem))]">
        <AppSidebar
          :championships="championships"
          :selected-id="sidebarSelectedId"
          :loading="championshipsState === 'loading'"
          :home-active="selection?.kind === 'championship'"
          :expanded="true"
          @home="onHome"
          @select="onSelectChampionship"
          @toggle="toggleSidebar"
        />
      </div>
    </dialog>
    <aside
      class="hidden lg:sticky lg:top-4 lg:z-0 lg:block lg:h-[calc(100vh-2rem)]"
      aria-label="Navegação principal"
    >
      <AppSidebar
        :championships="championships"
        :selected-id="sidebarSelectedId"
        :loading="championshipsState === 'loading'"
        :home-active="selection?.kind === 'championship'"
        :expanded="sidebarExpanded"
        @home="onHome"
        @select="onSelectChampionship"
        @toggle="toggleSidebar"
      />
    </aside>

    <div
      class="flex min-h-[calc(100vh-1.5rem)] min-w-0 flex-col overflow-hidden rounded-[20px] bg-surface ring-1 ring-line lg:min-h-[calc(100vh-2rem)]"
    >
      <AppTopbar :menu-open="menuOpen" @toggle-menu="menuOpen = !menuOpen" @refresh="onRefresh">
        <template #crumb>
          <button type="button" class="hover:text-ink" @click="onHome">Central de Futebol</button>
          <template v-if="selection?.kind === 'championship'">
            <span class="text-line"> / </span>
            <span>Campeonatos</span>
            <span class="text-line"> / </span>
            <span class="text-ink">{{ selection.championship.name }}</span>
          </template>
          <template v-else-if="selection?.kind === 'team'">
            <span class="text-line"> / </span>
            <span>Times</span>
            <span class="text-line"> / </span>
            <span class="text-ink">{{ selection.team.name }}</span>
          </template>
        </template>
        <template #search>
          <TeamSearch
            :query="searchQuery"
            :results="searchResults"
            :loading="searchState === 'loading'"
            :empty="searchState === 'empty'"
            :error="searchError"
            @query="searchTeams"
            @select="onSelectTeam"
          />
        </template>
      </AppTopbar>

      <main class="flex-1 px-4 py-5 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-4xl">
          <h1 class="text-[26px] font-semibold tracking-tight sm:text-[30px]">
            Central de Futebol
          </h1>
          <p class="mt-1 max-w-2xl text-[14px] text-muted">
            Consulte próximas partidas e resultados dos seus campeonatos e times.
          </p>

          <ErrorState
            v-if="championshipsState === 'error' && championshipsError"
            class="mt-5"
            :message="championshipsError"
            @retry="loadChampionships"
          />
          <ErrorState v-else-if="contextError" class="mt-5" :message="contextError" />
          <EmptyState
            v-else-if="championshipsState === 'empty'"
            class="mt-5"
            title="Nenhum campeonato disponível"
            description="Não há competições configuradas para consulta neste momento."
          />

          <AvailabilityNotice
            v-if="showSearchAvailability"
            class="mt-4"
            :meta="searchMeta"
            resource-label="o catálogo de times"
            incomplete-message="Cobertura incompleta: parte do catálogo de times pode estar indisponível."
          />

          <template v-if="selection">
            <FootballContext
              class="mt-5"
              :selection="selection"
              :synced-label="matchesSyncedLabel"
              :summary="contextSummary"
              @back="onHome"
            />

            <div class="mt-5">
              <MatchTabs :model-value="tab" @update:model-value="onTabChange" />
            </div>

            <div
              v-if="matchesState === 'success' || matchesState === 'empty'"
              class="mt-4 flex flex-col gap-3"
            >
              <div class="flex flex-wrap items-center justify-between gap-3">
                <MatchPeriodFilters
                  :model-value="periodFilter"
                  :tab="tab"
                  :compact="selection.kind === 'team'"
                  @update:model-value="onPeriodChange"
                />
                <p class="text-[13px] text-muted">{{ contextSummary }}</p>
              </div>
              <MatchVenueFilters
                v-if="selection.kind === 'team'"
                :model-value="venueFilter"
                @update:model-value="onVenueChange"
              />
            </div>

            <AvailabilityNotice
              class="mt-3"
              :meta="matchesMeta"
              resource-label="as partidas desta seleção"
              incomplete-message="Cobertura incompleta: parte das partidas do período pode estar indisponível."
            />

            <div
              :id="`panel-${tab}`"
              class="mt-4"
              role="tabpanel"
              :aria-labelledby="`tab-${tab}`"
              :aria-busy="matchesState === 'loading'"
            >
              <MatchSkeleton v-if="matchesState === 'loading'" />
              <ErrorState
                v-else-if="matchesState === 'error' && matchesError"
                :message="matchesError"
                @retry="loadMatches"
              />
              <EmptyState
                v-else-if="matchesState === 'empty' || showFilteredEmpty"
                :title="emptyTitle"
                :description="emptyDescription"
                :action-label="emptyAction"
                @action="onEmptyAction"
              />
              <div v-else-if="showMatchList" class="space-y-4">
                <NextMatchHighlight
                  v-if="featuredMatch"
                  :match="featuredMatch"
                  @select-team="onSelectMatchSide"
                />
                <MatchList
                  v-if="listedMatches.length > 0"
                  :matches="listedMatches"
                  :tab="tab"
                  @select-team="onSelectMatchSide"
                />
              </div>
            </div>
          </template>
        </div>
      </main>

      <footer class="border-t border-line px-6 py-3 text-[12px] text-muted">
        <AvailabilityNotice
          :meta="championshipsMeta"
          resource-label="o catálogo de campeonatos"
          incomplete-message="Cobertura incompleta: parte do catálogo de competições pode estar indisponível."
          show-sync
        />
      </footer>
    </div>
  </div>
</template>
