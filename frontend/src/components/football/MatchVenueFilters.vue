<script setup lang="ts">
import type { VenueFilter } from '@/navigation/hubRoute'

defineProps<{
  modelValue: VenueFilter
}>()

const emit = defineEmits<{
  'update:modelValue': [value: VenueFilter]
}>()

const options: { id: VenueFilter; label: string }[] = [
  { id: 'all', label: 'Todas' },
  { id: 'home', label: 'Mandante' },
  { id: 'away', label: 'Visitante' },
]
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtro de mando de campo">
    <span class="self-center text-[11px] font-semibold tracking-[0.14em] text-muted uppercase">
      Mando
    </span>
    <button
      v-for="item in options"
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
      {{ item.label }}
    </button>
  </div>
</template>
