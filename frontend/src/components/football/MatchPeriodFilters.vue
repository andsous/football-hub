<script setup lang="ts">
import type { MatchTab } from '@/types/football'
import type { PeriodFilter } from '@/utils/datetime'

defineProps<{
  tab: MatchTab
  modelValue: PeriodFilter
  compact?: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: PeriodFilter]
}>()

const fixtureFilters: { id: PeriodFilter; label: string }[] = [
  { id: 'all', label: 'Todas' },
  { id: 'today', label: 'Hoje' },
  { id: 'week', label: 'Próximos 7 dias' },
]

const resultFilters: { id: PeriodFilter; label: string }[] = [
  { id: 'all', label: 'Todos' },
  { id: 'today', label: 'Hoje' },
  { id: 'week', label: 'Últimos 7 dias' },
]
</script>

<template>
  <div
    class="flex flex-wrap gap-2"
    role="group"
    :aria-label="
      tab === 'fixtures'
        ? 'Filtro de período das próximas partidas'
        : 'Filtro de período dos resultados'
    "
  >
    <span
      v-if="compact"
      class="self-center text-[11px] font-semibold tracking-[0.14em] text-muted uppercase"
    >
      Período
    </span>
    <button
      v-for="item in tab === 'fixtures' ? fixtureFilters : resultFilters"
      :key="item.id"
      type="button"
      class="min-h-9 min-w-9 rounded-xl px-3 text-[13px] font-semibold transition duration-200"
      :class="
        modelValue === item.id
          ? 'bg-deep text-white'
          : 'bg-canvas text-muted ring-1 ring-line hover:text-ink'
      "
      :aria-pressed="modelValue === item.id"
      @click="emit('update:modelValue', item.id)"
    >
      {{ compact && item.id === 'week' ? '7 dias' : item.label }}
    </button>
  </div>
</template>
