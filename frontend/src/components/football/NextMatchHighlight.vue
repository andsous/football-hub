<script setup lang="ts">
import TeamCrest from '@/components/ui/TeamCrest.vue'
import type { FootballMatch, MatchSide } from '@/types/football'
import { formatMatchDateLabel, formatMatchTime } from '@/utils/datetime'

defineProps<{
  match: FootballMatch
}>()

const emit = defineEmits<{
  selectTeam: [side: MatchSide]
}>()
</script>

<template>
  <article class="rounded-2xl bg-mint px-5 py-4 ring-1 ring-primary/10">
    <p class="text-[11px] font-semibold tracking-[0.14em] text-primary uppercase">
      Próxima partida
    </p>
    <div class="mt-3 flex items-center justify-between gap-3">
      <button
        type="button"
        class="flex min-w-0 flex-1 items-center justify-end gap-2 rounded-xl px-1 py-1 hover:bg-white/60"
        :aria-label="`Consultar ${match.home_team.name}`"
        @click="emit('selectTeam', match.home_team)"
      >
        <span class="truncate text-[15px] font-semibold text-ink">{{ match.home_team.name }}</span>
        <TeamCrest :src="match.home_team.crest_url" :alt="match.home_team.name" size="lg" />
      </button>
      <div class="text-center">
        <p class="text-[28px] font-semibold tabular-nums text-deep">
          {{ formatMatchTime(match.scheduled_at) }}
        </p>
        <p class="text-[12px] text-muted">{{ formatMatchDateLabel(match.scheduled_at) }}</p>
      </div>
      <button
        type="button"
        class="flex min-w-0 flex-1 items-center gap-2 rounded-xl px-1 py-1 hover:bg-white/60"
        :aria-label="`Consultar ${match.away_team.name}`"
        @click="emit('selectTeam', match.away_team)"
      >
        <TeamCrest :src="match.away_team.crest_url" :alt="match.away_team.name" size="lg" />
        <span class="truncate text-[15px] font-semibold text-ink">{{ match.away_team.name }}</span>
      </button>
    </div>
    <p class="mt-2 text-center text-[12px] text-muted">
      {{ match.championship.name }}
      <template v-if="match.venue"> · {{ match.venue }}</template>
    </p>
  </article>
</template>
