<script setup lang="ts">
import type { Operation } from '@/lib/types'
import { date, marketplaceName, money, pieces } from '@/lib/format'
import { METRIC_LABELS } from '@/lib/types'
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import { Skeleton } from '@/components/ui/skeleton'

const FORMULAS = {
  revenue: 'Сумма по продажам: количество × цена',
  cogs: 'Сумма по списанным партиям: количество × цена закупки. Партии списываются по FIFO',
  commission: 'Комиссия площадки по каждой продаже',
  logistics: 'Логистика по каждой продаже',
  advertising: 'Реклама по каждой продаже',
  expenses: 'Комиссия + логистика + реклама',
  profit: 'Выручка − себестоимость − комиссия − логистика − реклама',
}

const detail = useDetail()
const period = usePeriod()
const { data, isPending, error } = useOperations()
const open = computed({ get: () => detail.value !== null, set: (value) => { if (!value) detail.value = null } })

const periodText = computed(() => {
  const { from, to } = period.value
  if (!from && !to) return 'за всё время'
  return [from && `с ${date(from)}`, to && `по ${date(to)}`].filter(Boolean).join(' ')
})
// Себестоимость и расходы приходят со знаком минус, отдельный показатель показываем как в отчёте
const sign = computed(() => detail.value && ['revenue', 'profit'].includes(detail.value.metric) ? 1 : -1)

const sales = computed(() => {
  const groups = new Map<number, { rows: Operation[], total: number }>()
  for (const row of data.value?.rows ?? []) {
    const group = groups.get(row.sale_id) ?? { rows: [], total: 0 }
    group.rows.push(row)
    group.total += row.amount
    groups.set(row.sale_id, group)
  }
  return [...groups.values()]
})

function explain(row: Operation) {
  if (row.quantity === null || row.unit_amount === null) return ''
  const batch = row.received_on ? `, партия от ${date(row.received_on)}` : ''
  return `${pieces(row.quantity)} × ${money(row.unit_amount)}${batch}`
}
</script>

<template>
  <Sheet v-model:open="open">
    <SheetContent class="w-full gap-0 overflow-y-auto sm:max-w-xl">
      <SheetHeader v-if="detail" class="border-b">
        <SheetTitle class="text-lg">
          {{ METRIC_LABELS[detail.metric] }}<template v-if="data">: {{ money(data.total * sign) }}</template>
        </SheetTitle>
        <SheetDescription>{{ [detail.context, periodText].filter(Boolean).join(', ') }}</SheetDescription>
        <p class="text-sm">{{ FORMULAS[detail.metric] }}</p>
      </SheetHeader>
      <div class="space-y-5 p-4">
        <p v-if="error" class="text-destructive">{{ errorText(error) }}</p>
        <Skeleton v-else-if="isPending" class="h-40" />
        <p v-else-if="!sales.length" class="text-muted-foreground">За этот период операций нет</p>
        <section v-for="sale in sales" :key="sale.rows[0]!.sale_id">
          <h3 class="flex justify-between gap-4 border-b pb-1.5 text-sm font-medium">
            <span>{{ date(sale.rows[0]!.occurred_on) }}, {{ sale.rows[0]!.product }}, {{ marketplaceName(sale.rows[0]!.marketplace) }}</span>
            <span>{{ money(sale.total * sign) }}</span>
          </h3>
          <dl>
            <div v-for="(row, i) in sale.rows" :key="i" class="flex justify-between gap-4 py-1.5 text-sm text-muted-foreground">
              <dt>{{ METRIC_LABELS[row.kind] }} <span v-if="explain(row)">({{ explain(row) }})</span></dt>
              <dd class="text-foreground">{{ money(row.amount * sign) }}</dd>
            </div>
          </dl>
        </section>
      </div>
    </SheetContent>
  </Sheet>
</template>
