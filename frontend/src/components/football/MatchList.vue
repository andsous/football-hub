<script setup lang="ts">
import { computed } from 'vue'
import MatchCard from '@/components/football/MatchCard.vue'
import type { FootballMatch, MatchSide, MatchTab } from '@/types/football'
import { dateGroupKey, formatMatchDateLabel } from '@/utils/datetime'

const props = defineProps<{
  matches: FootballMatch[]
  tab: MatchTab
}>()

const emit = defineEmits<{
  selectTeam: [side: MatchSide]
}>()

type MatchGroup = {
  key: string
  label: string
  matches: FootballMatch[]
}

const groups = computed<MatchGroup[]>(() => {
  const result: MatchGroup[] = []

  for (const match of props.matches) {
    const key = dateGroupKey(match.scheduled_at)
    const last = result[result.length - 1]
    if (last && last.key === key) {
      last.matches.push(match)
    } else {
      result.push({
        key,
        label: formatMatchDateLabel(match.scheduled_at),
        matches: [match],
      })
    }
  }

  return result
})
</script>

<template>
  <div class="mx-auto max-w-3xl overflow-hidden rounded-2xl bg-surface ring-1 ring-line">
    <section v-for="group in groups" :key="group.key">
      <h3
        class="border-b border-line bg-canvas px-4 py-2 text-[12px] font-semibold text-ink sm:px-5"
      >
        {{ group.label }}
      </h3>
      <div class="divide-y divide-line">
        <MatchCard
          v-for="match in group.matches"
          :key="match.id"
          :match="match"
          :tab="tab"
          @select-team="emit('selectTeam', $event)"
        />
      </div>
    </section>
  </div>
</template>
