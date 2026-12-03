<script setup lang="ts">
import { computed } from 'vue'
import TeamCrest from '@/components/ui/TeamCrest.vue'
import type { FootballMatch, MatchSide, MatchTab } from '@/types/football'
import { formatMatchTime } from '@/utils/datetime'
import { formatScore, winnerSide } from '@/utils/score'

const props = defineProps<{
  match: FootballMatch
  tab: MatchTab
}>()

const emit = defineEmits<{
  selectTeam: [side: MatchSide]
}>()

const winner = computed(() =>
  props.tab === 'results' ? winnerSide(props.match.score.home, props.match.score.away) : null,
)
</script>

<template>
  <article
    class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 px-3 py-2.5 transition duration-200 hover:bg-canvas sm:gap-3 sm:px-4"
  >
    <button
      type="button"
      class="flex min-w-0 w-full cursor-pointer items-center justify-end gap-2 rounded-lg px-1 py-1 text-right hover:bg-surface"
      :aria-label="`Consultar ${match.home_team.name}`"
      @click="emit('selectTeam', match.home_team)"
    >
      <span
        class="min-w-0 truncate text-[15px] text-ink"
        :class="winner === 'home' ? 'font-bold' : 'font-medium'"
      >
        {{ match.home_team.name }}
      </span>
      <TeamCrest :src="match.home_team.crest_url" :alt="match.home_team.name" size="lg" />
    </button>
    <div class="min-w-[5.5rem] text-center">
      <p
        v-if="tab === 'results'"
        class="text-[28px] leading-none font-semibold tabular-nums text-ink"
        :aria-label="`Placar ${formatScore(match.score.home)} a ${formatScore(match.score.away)}`"
      >
        <span :class="winner === 'home' ? 'text-deep' : ''">{{
          formatScore(match.score.home)
        }}</span>
        <span class="px-1 text-base font-medium text-muted">×</span>
        <span :class="winner === 'away' ? 'text-deep' : ''">{{
          formatScore(match.score.away)
        }}</span>
      </p>
      <p v-else class="text-[28px] leading-none font-semibold tabular-nums text-deep">
        {{ formatMatchTime(match.scheduled_at) }}
      </p>
      <p class="mt-1 text-[11px] font-medium tracking-wide text-muted uppercase">
        {{ tab === 'results' ? 'Encerrada' : 'Programada' }}
      </p>
    </div>
    <button
      type="button"
      class="flex min-w-0 w-full cursor-pointer items-center gap-2 rounded-lg px-1 py-1 text-left hover:bg-surface"
      :aria-label="`Consultar ${match.away_team.name}`"
      @click="emit('selectTeam', match.away_team)"
    >
      <TeamCrest :src="match.away_team.crest_url" :alt="match.away_team.name" size="lg" />
      <span
        class="min-w-0 truncate text-[15px] text-ink"
        :class="winner === 'away' ? 'font-bold' : 'font-medium'"
      >
        {{ match.away_team.name }}
      </span>
    </button>
    <p class="col-span-3 truncate text-center text-[12px] text-muted">
      {{ match.championship.name }}
      <template v-if="tab === 'results'"> · {{ formatMatchTime(match.scheduled_at) }}</template>
      <template v-if="match.venue"> · {{ match.venue }}</template>
    </p>
  </article>
</template>
