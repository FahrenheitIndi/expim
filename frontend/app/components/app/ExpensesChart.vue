<script setup lang="ts">
import type { Figures, Metric } from '@/lib/types'
import { margin, marketplaceName, money } from '@/lib/format'
import { METRIC_LABELS } from '@/lib/types'

const props = defineProps<{ total: Figures, cells: Figures[] }>()
const detail = useDetail()

const KINDS = ['commission', 'logistics', 'advertising'] as const satisfies Metric[]
const rows = computed(() => props.cells.filter(cell => cell.expenses > 0).sort((a, b) => b.expenses - a.expenses))
const max = computed(() => Math.max(...rows.value.map(row => row.expenses), 1))
const name = (row: Figures) => `${row.product}, ${marketplaceName(row.marketplace!)}`
const share = (row: Figures) => margin(row.revenue ? 100 * row.expenses / row.revenue : null)
</script>

<template>
  <div class="space-y-5">
    <div class="grid grid-cols-3 gap-3">
      <button
        v-for="kind in KINDS" :key="kind" class="rounded-md text-left hover:bg-muted focus-visible:ring-3"
        @click="detail = { metric: kind }"
      >
        <span class="flex items-center gap-1.5 text-sm text-muted-foreground">
          <i class="size-2.5 rounded-xs" :style="{ background: `var(--series-${kind})` }" />{{ METRIC_LABELS[kind] }}
        </span>
        <span class="text-lg font-medium">{{ money(total[kind]) }}</span>
      </button>
    </div>
    <p v-if="!rows.length" class="text-muted-foreground">За этот период расходов нет</p>
    <ul class="space-y-3.5">
      <li v-for="row in rows" :key="name(row)">
        <div class="mb-1 flex flex-wrap justify-between gap-x-3 text-sm">
          <span>{{ name(row) }}</span>
          <span><b class="font-medium">{{ money(row.expenses) }}</b> <span class="text-muted-foreground">({{ share(row) }} выручки)</span></span>
        </div>
        <div class="flex h-4 gap-0.5" :style="{ width: `${100 * row.expenses / max}%` }">
          <template v-for="kind in KINDS" :key="kind">
            <button
              v-if="row[kind] > 0" class="h-full min-w-1 last:rounded-r hover:opacity-80 focus-visible:ring-3"
              :style="{ flexGrow: row[kind], flexBasis: 0, background: `var(--series-${kind})` }"
              :title="`${METRIC_LABELS[kind]}: ${money(row[kind])}`" :aria-label="`${name(row)}, ${METRIC_LABELS[kind]}: ${money(row[kind])}`"
              @click="detail = { metric: kind, product_id: row.product_id, marketplace: row.marketplace, context: name(row) }"
            />
          </template>
        </div>
      </li>
    </ul>
  </div>
</template>
