<script setup lang="ts">
import TeamCrest from '@/components/ui/TeamCrest.vue'
import type { Selection } from '@/types/football'

defineProps<{
  selection: Selection
  syncedLabel?: string | null
  summary?: string | null
}>()

const emit = defineEmits<{
  back: []
}>()
</script>

<template>
  <section class="pitch-lines relative overflow-hidden rounded-[20px] px-5 py-4 text-white">
    <div class="relative flex items-center gap-4">
      <TeamCrest
        v-if="selection.kind === 'championship'"
        :src="selection.championship.emblem_url"
        :alt="selection.championship.name"
        size="xl"
      />
      <TeamCrest v-else :src="selection.team.crest_url" :alt="selection.team.name" size="xl" />
      <div class="min-w-0 flex-1">
        <p class="text-[11px] font-semibold tracking-[0.16em] text-white/65 uppercase">
          {{ selection.kind === 'championship' ? 'Campeonato' : 'Time' }}
        </p>
        <h2 class="mt-1 text-[22px] leading-tight font-semibold text-pretty sm:text-[26px]">
          {{
            selection.kind === 'championship'
              ? selection.championship.name
              : selection.team.name || 'Carregando time'
          }}
        </h2>
        <p class="mt-1 text-[13px] text-white/70">
          <template v-if="selection.kind === 'championship' && selection.championship.country">
            {{ selection.championship.country }}
            <span aria-hidden="true"> · </span>
          </template>
          <template v-if="summary">{{ summary }}</template>
        </p>
        <p v-if="syncedLabel" class="mt-1 text-[12px] text-white/55">
          Última sincronização {{ syncedLabel }}
        </p>
      </div>
      <button
        v-if="selection.kind === 'team'"
        type="button"
        class="shrink-0 rounded-xl bg-white/12 px-3 py-2 text-[13px] font-medium ring-1 ring-white/15 transition hover:bg-white/18"
        @click="emit('back')"
      >
        Voltar ao campeonato
      </button>
    </div>
  </section>
</template>
