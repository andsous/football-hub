<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = withDefaults(
  defineProps<{
    src: string | null
    alt: string
    size?: 'sm' | 'md' | 'lg' | 'xl'
  }>(),
  { size: 'md' },
)

const failed = ref(false)

watch(
  () => props.src,
  () => {
    failed.value = false
  },
)

const dimension = computed(() => {
  if (props.size === 'sm') {
    return 24
  }
  if (props.size === 'lg') {
    return 40
  }
  if (props.size === 'xl') {
    return 72
  }
  return 32
})

const showImage = computed(() => Boolean(props.src) && !failed.value)
</script>

<template>
  <span
    class="inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-surface text-xs font-semibold text-muted ring-1 ring-line"
    :style="{ width: `${dimension}px`, height: `${dimension}px` }"
    role="img"
    :aria-label="alt"
  >
    <img
      v-if="showImage"
      :src="src ?? undefined"
      alt=""
      :width="dimension"
      :height="dimension"
      loading="lazy"
      decoding="async"
      class="h-full w-full object-contain"
      @error="failed = true"
    />
    <span v-else aria-hidden="true">{{ alt.slice(0, 1) }}</span>
  </span>
</template>
