<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import TeamCrest from '@/components/ui/TeamCrest.vue'
import type { Team } from '@/types/football'

const props = defineProps<{
  query: string
  results: Team[]
  loading: boolean
  empty: boolean
  error: string | null
}>()

const emit = defineEmits<{
  query: [value: string]
  select: [team: Team]
}>()

const open = ref(false)
const activeIndex = ref(-1)
const inputRef = ref<HTMLInputElement | null>(null)
const rootRef = ref<HTMLElement | null>(null)
const localQuery = ref(props.query)
let debounceId: ReturnType<typeof setTimeout> | undefined

const listId = 'team-search-results'

const showPanel = computed(
  () =>
    open.value &&
    localQuery.value.trim().length > 0 &&
    (props.loading || props.empty || props.error !== null || props.results.length > 0),
)

watch(
  () => props.query,
  (value) => {
    localQuery.value = value
  },
)

watch(
  () => props.results,
  () => {
    activeIndex.value = -1
  },
)

function scheduleSearch(value: string): void {
  window.clearTimeout(debounceId)
  debounceId = setTimeout(() => {
    emit('query', value)
  }, 350)
}

function onInput(event: Event): void {
  const target = event.target
  if (!(target instanceof HTMLInputElement)) {
    return
  }

  localQuery.value = target.value.slice(0, 64)
  open.value = true
  scheduleSearch(localQuery.value)
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    open.value = false
    return
  }

  if (!showPanel.value || props.results.length === 0) {
    return
  }

  if (event.key === 'ArrowDown') {
    event.preventDefault()
    activeIndex.value = activeIndex.value < 0 ? 0 : (activeIndex.value + 1) % props.results.length
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    activeIndex.value =
      activeIndex.value < 0
        ? props.results.length - 1
        : (activeIndex.value - 1 + props.results.length) % props.results.length
  } else if (event.key === 'Enter') {
    event.preventDefault()
    if (activeIndex.value < 0) {
      return
    }
    const team = props.results[activeIndex.value]
    if (team) {
      choose(team)
    }
  }
}

function choose(team: Team): void {
  emit('select', team)
  open.value = false
  void nextTick(() => inputRef.value?.blur())
}

function onDocumentClick(event: MouseEvent): void {
  const target = event.target
  if (target instanceof Node && rootRef.value?.contains(target)) {
    return
  }
  open.value = false
}

window.addEventListener('click', onDocumentClick)

onUnmounted(() => {
  window.clearTimeout(debounceId)
  window.removeEventListener('click', onDocumentClick)
})
</script>

<template>
  <div ref="rootRef" class="relative w-full">
    <label for="team-search" class="sr-only">Pesquisar time</label>
    <div class="relative">
      <span
        class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted"
        aria-hidden="true"
      >
        <svg
          viewBox="0 0 20 20"
          class="h-4 w-4"
          fill="none"
          stroke="currentColor"
          stroke-width="1.8"
        >
          <circle cx="8.5" cy="8.5" r="5.5" />
          <path d="M12.5 12.5 16 16" stroke-linecap="round" />
        </svg>
      </span>
      <input
        id="team-search"
        ref="inputRef"
        :value="localQuery"
        type="search"
        maxlength="64"
        autocomplete="off"
        placeholder="Pesquisar time por nome"
        class="h-10 w-full rounded-xl bg-canvas pr-20 pl-10 text-[14px] text-ink ring-1 ring-line placeholder:text-muted"
        role="combobox"
        :aria-expanded="showPanel"
        aria-autocomplete="list"
        :aria-controls="listId"
        :aria-activedescendant="
          showPanel && results[activeIndex] ? `team-option-${results[activeIndex].id}` : undefined
        "
        @input="onInput"
        @focus="open = true"
        @keydown="onKeydown"
      />
      <span
        v-if="loading"
        class="absolute inset-y-0 right-3 flex items-center text-[12px] text-muted"
        aria-live="polite"
      >
        Buscando…
      </span>
    </div>
    <div
      v-if="showPanel"
      :id="listId"
      class="absolute z-30 mt-2 max-h-80 w-full overflow-auto rounded-[12px] border border-line bg-surface shadow-lift"
      role="listbox"
    >
      <p v-if="error" class="px-4 py-3 text-sm text-danger" role="alert">{{ error }}</p>
      <p v-else-if="empty" class="px-4 py-3 text-sm text-muted">
        Nenhum time corresponde à pesquisa.
      </p>
      <button
        v-for="(team, index) in results"
        :id="`team-option-${team.id}`"
        :key="team.id"
        type="button"
        role="option"
        class="flex w-full items-center gap-3 px-4 py-3 text-left"
        :class="index === activeIndex ? 'bg-mint' : 'hover:bg-canvas'"
        :aria-selected="index === activeIndex"
        @click="choose(team)"
      >
        <TeamCrest :src="team.crest_url" :alt="team.name" size="md" />
        <span class="min-w-0">
          <span class="block truncate text-[15px] font-semibold text-ink">{{ team.name }}</span>
          <span
            v-if="team.short_name && team.short_name !== team.name"
            class="block truncate text-[13px] text-muted"
          >
            {{ team.short_name }}
          </span>
        </span>
      </button>
    </div>
  </div>
</template>
