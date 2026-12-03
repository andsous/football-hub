<script setup lang="ts">
import ChampionshipSelector from '@/components/football/ChampionshipSelector.vue'
import HubMark from '@/components/ui/HubMark.vue'
import type { Championship } from '@/types/football'

defineProps<{
  championships: Championship[]
  selectedId: number | null
  loading: boolean
  homeActive: boolean
  expanded: boolean
}>()

const emit = defineEmits<{
  home: []
  select: [championship: Championship]
  toggle: []
}>()
</script>

<template>
  <div
    class="flex h-full min-h-0 flex-col rounded-[24px] bg-sidebar text-sidebar-text ring-1 ring-white/10"
  >
    <div class="flex items-center gap-3 px-4 py-5" :class="expanded ? '' : 'justify-center'">
      <HubMark :size="36" variant="on-dark" />
      <div v-if="expanded" class="min-w-0">
        <p class="text-[16px] font-semibold tracking-tight">Football Hub</p>
        <p class="text-[12px] text-sidebar-muted">Sports Intelligence</p>
      </div>
    </div>

    <nav class="min-h-0 flex-1 overflow-y-auto px-3 pb-3" aria-label="Navegação principal">
      <p
        v-if="expanded"
        class="mb-2 px-2 text-[11px] font-semibold tracking-[0.16em] text-sidebar-muted uppercase"
      >
        Explorar
      </p>
      <button
        type="button"
        class="mb-4 flex w-full items-center gap-3 rounded-xl px-2 py-2.5 text-left text-[14px] font-semibold transition duration-200"
        :class="[
          homeActive ? 'bg-sidebar-active' : 'hover:bg-white/8',
          expanded ? '' : 'justify-center',
        ]"
        title="Central de Futebol"
        @click="emit('home')"
      >
        <svg
          viewBox="0 0 24 24"
          class="h-5 w-5 shrink-0 text-accent"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"
          aria-hidden="true"
        >
          <path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1z" />
        </svg>
        <span v-if="expanded">Central de Futebol</span>
      </button>

      <ChampionshipSelector
        :championships="championships"
        :selected-id="selectedId"
        :loading="loading"
        :compact="!expanded"
        @select="emit('select', $event)"
      />
    </nav>

    <div class="border-t border-white/10 px-3 py-3">
      <button
        type="button"
        class="hidden h-10 w-full items-center justify-center rounded-xl text-sidebar-muted transition duration-200 hover:bg-white/8 hover:text-sidebar-text lg:flex"
        :aria-label="expanded ? 'Recolher navegação' : 'Expandir navegação'"
        :title="expanded ? 'Recolher' : 'Expandir'"
        @click="emit('toggle')"
      >
        <svg
          viewBox="0 0 24 24"
          class="h-5 w-5 transition duration-200"
          :class="expanded ? '' : 'rotate-180'"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
        >
          <path d="M15 6 9 12l6 6" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
      <p v-if="expanded" class="mt-2 px-1 text-[11px] leading-5 text-sidebar-muted">
        Dados: Football-Data.org
        <br />
        Football Hub · DataBite
      </p>
    </div>
  </div>
</template>
