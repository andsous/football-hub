<template>
  <div class="overflow-hidden rounded-[12px] bg-surface ring-1 ring-line" aria-hidden="true">
    <div class="h-11 bg-canvas" />
    <div v-for="item in 4" :key="item" class="h-[92px] border-t border-line">
      <div class="mx-6 mt-6 h-8 animate-pulse rounded-md bg-line/80" />
    </div>
  </div>
</template>
