<script setup lang="ts">
import { onMounted, ref } from 'vue'

type BackendStatus = 'checking' | 'ok' | 'error'

const backendStatus = ref<BackendStatus>('checking')

onMounted(async () => {
  try {
    const response = await fetch('/api/health')
    backendStatus.value = response.ok ? 'ok' : 'error'
  } catch {
    backendStatus.value = 'error'
  }
})
</script>

<template>
  <main class="min-h-screen bg-slate-950 px-6 py-16 text-slate-100">
    <section class="mx-auto max-w-2xl rounded-2xl border border-slate-800 bg-slate-900 p-8 shadow-xl">
      <p class="text-sm font-medium uppercase tracking-wide text-emerald-400">DataBite</p>
      <h1 class="mt-2 text-3xl font-semibold">Football Hub</h1>
      <p class="mt-4 text-slate-300">
        Consulta de campeonatos, partidas futuras e resultados recentes.
      </p>
      <p class="mt-6 text-sm text-slate-400">
        Ambiente inicial. A interface funcional será implementada nas próximas fases.
      </p>
      <p class="mt-4 text-sm">
        Backend:
        <span v-if="backendStatus === 'checking'" class="text-amber-300">verificando…</span>
        <span v-else-if="backendStatus === 'ok'" class="text-emerald-400">disponível</span>
        <span v-else class="text-rose-400">indisponível</span>
      </p>
    </section>
  </main>
</template>
