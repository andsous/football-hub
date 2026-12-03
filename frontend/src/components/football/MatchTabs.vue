<script setup lang="ts">
import { nextTick, useTemplateRef } from 'vue'
import type { MatchTab } from '@/types/football'

const props = defineProps<{
  modelValue: MatchTab
}>()

const emit = defineEmits<{
  'update:modelValue': [value: MatchTab]
}>()

const tabs: { id: MatchTab; label: string }[] = [
  { id: 'fixtures', label: 'Próximas partidas' },
  { id: 'results', label: 'Resultados recentes' },
]

const tablist = useTemplateRef<HTMLElement>('tablist')

function select(id: MatchTab): void {
  if (props.modelValue === id) {
    return
  }

  emit('update:modelValue', id)
}

function focusTab(id: MatchTab): void {
  const button = tablist.value?.querySelector<HTMLButtonElement>(`#tab-${id}`)
  button?.focus()
}

function onKeydown(event: KeyboardEvent): void {
  if (
    event.key !== 'ArrowRight' &&
    event.key !== 'ArrowLeft' &&
    event.key !== 'Home' &&
    event.key !== 'End'
  ) {
    return
  }

  event.preventDefault()

  const ids = tabs.map((item) => item.id)
  const current = ids.indexOf(props.modelValue)
  const next =
    event.key === 'ArrowRight'
      ? (current + 1) % ids.length
      : event.key === 'ArrowLeft'
        ? (current - 1 + ids.length) % ids.length
        : event.key === 'Home'
          ? 0
          : ids.length - 1

  const nextId = ids[next]
  if (nextId === undefined) {
    return
  }

  select(nextId)
  void nextTick(() => focusTab(nextId))
}
</script>

<template>
  <div
    ref="tablist"
    role="tablist"
    aria-label="Tipo de partidas"
    class="flex gap-6 border-b border-line"
    @keydown="onKeydown"
  >
    <button
      v-for="item in tabs"
      :id="`tab-${item.id}`"
      :key="item.id"
      type="button"
      role="tab"
      class="-mb-px min-h-11 border-b-2 px-0.5 text-[14px] font-semibold transition"
      :class="
        modelValue === item.id
          ? 'border-primary text-ink'
          : 'border-transparent text-muted hover:text-ink'
      "
      :aria-selected="modelValue === item.id"
      :tabindex="modelValue === item.id ? 0 : -1"
      :aria-controls="`panel-${item.id}`"
      @click="select(item.id)"
    >
      {{ item.label }}
    </button>
  </div>
</template>
