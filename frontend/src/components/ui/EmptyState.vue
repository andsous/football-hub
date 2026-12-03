<script setup lang="ts">
defineProps<{
  title: string
  description?: string
  actionLabel?: string
}>()

const emit = defineEmits<{
  action: []
}>()
</script>

<template>
  <div class="rounded-2xl bg-surface px-5 py-8 text-center ring-1 ring-line">
    <svg viewBox="0 0 48 48" class="mx-auto h-12 w-12 text-primary" fill="none" aria-hidden="true">
      <circle cx="24" cy="24" r="15" stroke="currentColor" stroke-width="1.8" />
      <path
        stroke="currentColor"
        stroke-linecap="round"
        stroke-width="1.6"
        d="M24 9v6M24 33v6M9 24h6M33 24h6"
      />
      <circle cx="24" cy="24" r="5" stroke="currentColor" stroke-width="1.6" />
    </svg>
    <p class="mt-4 text-lg font-semibold text-ink">{{ title }}</p>
    <p v-if="description" class="mx-auto mt-2 max-w-md text-[15px] text-muted">{{ description }}</p>
    <button
      v-if="actionLabel"
      type="button"
      class="mt-5 inline-flex min-h-11 items-center rounded-[10px] bg-deep px-4 text-[15px] font-semibold text-white transition hover:bg-primary"
      @click="emit('action')"
    >
      {{ actionLabel }}
    </button>
  </div>
</template>
