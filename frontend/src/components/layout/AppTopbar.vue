<script setup lang="ts">
defineProps<{
  menuOpen: boolean
}>()

const emit = defineEmits<{
  toggleMenu: []
  refresh: []
}>()
</script>

<template>
  <header
    class="flex min-h-16 flex-wrap items-center gap-x-3 gap-y-2 border-b border-line bg-surface/90 px-4 py-2 backdrop-blur-sm sm:flex-nowrap sm:px-6"
  >
    <button
      id="nav-menu-button"
      type="button"
      class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-ink lg:hidden"
      :aria-expanded="menuOpen"
      aria-controls="mobile-sidebar"
      :aria-label="menuOpen ? 'Fechar navegação' : 'Abrir navegação'"
      @click="emit('toggleMenu')"
    >
      <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8">
        <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round" />
      </svg>
    </button>

    <div class="min-w-0 flex-1">
      <p class="truncate text-[13px] text-muted">
        <slot name="crumb" />
      </p>
    </div>

    <div class="w-full max-w-sm min-w-0">
      <slot name="search" />
    </div>

    <button
      type="button"
      class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-muted transition hover:bg-canvas hover:text-ink"
      aria-label="Atualizar consulta atual"
      title="Atualizar consulta"
      @click="emit('refresh')"
    >
      <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7">
        <path
          d="M4.5 12a7.5 7.5 0 0 1 12.7-5.4L19 9M19.5 12a7.5 7.5 0 0 1-12.7 5.4L5 15"
          stroke-linecap="round"
        />
        <path d="M19 5v4h-4M5 19v-4h4" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </button>
    <p class="hidden shrink-0 text-[12px] font-medium text-muted lg:block">Horário de Brasília</p>
  </header>
</template>
