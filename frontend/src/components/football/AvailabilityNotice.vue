<script setup lang="ts">
import { computed } from 'vue'
import type { ResponseMeta } from '@/types/football'
import { formatSyncedAt } from '@/utils/datetime'

const props = defineProps<{
  meta: ResponseMeta | null
  resourceLabel: string
  incompleteMessage?: string
  showSync?: boolean
}>()

const syncedLabel = computed(() => {
  if (!props.meta?.last_synced_at) {
    return null
  }

  return formatSyncedAt(props.meta.last_synced_at)
})

const isFresh = computed(() => Boolean(props.meta && !props.meta.stale && props.meta.complete))
</script>

<template>
  <div v-if="meta" class="space-y-2 text-sm">
    <p v-if="meta.stale" class="rounded-xl bg-stale-bg px-3 py-2.5 text-stale" role="status">
      Dados desatualizados. Exibindo a última sincronização disponível de {{ resourceLabel }}.
    </p>
    <p v-else-if="isFresh && showSync && syncedLabel" class="text-[13px] text-muted" role="status">
      Dados atualizados. {{ resourceLabel }} sincronizado em {{ syncedLabel }}.
    </p>
    <p v-else-if="isFresh && syncedLabel" class="text-[13px] text-muted" role="status">
      Dados atualizados em {{ syncedLabel }}.
    </p>
    <p
      v-if="!meta.complete"
      class="rounded-xl bg-surface px-3 py-2.5 text-muted ring-1 ring-line"
      role="status"
    >
      {{ incompleteMessage ?? 'Cobertura incompleta para este recurso.' }}
    </p>
    <p v-if="showSync && !isFresh && syncedLabel && !meta.stale" class="text-[13px] text-muted">
      {{ resourceLabel }} atualizado em {{ syncedLabel }}
    </p>
  </div>
</template>
