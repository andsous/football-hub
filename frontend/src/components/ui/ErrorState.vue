<script setup lang="ts">
defineProps<{
  message: string
}>()

const emit = defineEmits<{
  retry: []
}>()
</script>

<template>
  <div
    class="rounded-[12px] border border-danger/20 bg-danger-bg px-5 py-5 text-[15px] text-danger"
    role="alert"
  >
    <p class="font-semibold">Não foi possível concluir a consulta</p>
    <p class="mt-1">{{ message }}</p>
    <button
      type="button"
      class="mt-4 min-h-10 rounded-[10px] bg-surface px-4 text-[13px] font-semibold text-ink ring-1 ring-line transition hover:bg-canvas"
      @click="emit('retry')"
    >
      Tentar novamente
    </button>
  </div>
</template>
