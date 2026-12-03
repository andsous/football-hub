<script setup lang="ts">
import TeamCrest from '@/components/ui/TeamCrest.vue'
import type { Championship } from '@/types/football'

defineProps<{
  championships: Championship[]
  selectedId: number | null
  loading: boolean
  compact?: boolean
}>()

const emit = defineEmits<{
  select: [championship: Championship]
}>()
</script>

<template>
  <div>
    <p
      v-if="!compact"
      class="mb-2 px-2 text-[11px] font-semibold tracking-[0.16em] text-sidebar-muted uppercase"
    >
      Campeonatos
    </p>
    <div v-if="loading" class="space-y-2" aria-busy="true" aria-label="Carregando campeonatos">
      <div v-for="item in 5" :key="item" class="h-11 animate-pulse rounded-xl bg-white/10" />
    </div>
    <div v-else class="space-y-1" role="listbox" aria-label="Campeonatos disponíveis">
      <button
        v-for="championship in championships"
        :key="championship.id"
        type="button"
        role="option"
        class="flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition duration-200"
        :class="
          selectedId === championship.id
            ? 'bg-sidebar-active text-sidebar-text'
            : 'text-sidebar-text/90 hover:bg-white/8'
        "
        :aria-selected="selectedId === championship.id"
        :title="compact ? championship.name : undefined"
        @click="emit('select', championship)"
      >
        <TeamCrest :src="championship.emblem_url" :alt="championship.name" size="md" />
        <span v-if="!compact" class="min-w-0">
          <span class="block text-[14px] leading-5 font-semibold text-pretty break-words">
            {{ championship.name }}
          </span>
          <span v-if="championship.country" class="mt-0.5 block text-[12px] text-sidebar-muted">
            {{ championship.country }}
          </span>
        </span>
      </button>
    </div>
  </div>
</template>
