<script setup lang="ts">
withDefaults(
  defineProps<{
    size?: number
    variant?: 'on-dark' | 'on-light'
  }>(),
  { size: 36, variant: 'on-light' },
)
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 40 40"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    aria-hidden="true"
  >
    <circle cx="20" cy="20" r="19" :fill="variant === 'on-dark' ? '#ECFDF5' : '#064E3B'" />
    <circle
      cx="20"
      cy="20"
      r="13.5"
      :stroke="variant === 'on-dark' ? '#064E3B' : '#ECFDF5'"
      stroke-width="1.4"
    />
    <path
      :fill="variant === 'on-dark' ? '#064E3B' : '#ECFDF5'"
      d="M20 13.2 23.1 15.4 22 19.1 18 19.1 16.9 15.4Z"
    />
    <path
      :stroke="variant === 'on-dark' ? '#064E3B' : '#ECFDF5'"
      stroke-linecap="round"
      stroke-width="1.3"
      d="M20 13.2 22.6 8.4M23.1 15.4 29 13.8M22 19.1 27.6 23.8M18 19.1 12.4 23.8M16.9 15.4 11 13.8M20 13.2 17.4 8.4"
    />
  </svg>
</template>
