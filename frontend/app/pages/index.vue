<script setup lang="ts">
import { TriangleAlert } from '@lucide/vue'
import type { Column } from '@/lib/table'
import type { Figures, Metric } from '@/lib/types'
import { margin, marketplaceName, money, pieces } from '@/lib/format'
import { METRIC_LABELS } from '@/lib/types'
import DataTable from '@/components/app/DataTable.vue'
import ExpensesChart from '@/components/app/ExpensesChart.vue'
import { Button } from '@/components/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'

const { data, error } = useOverview()
const { data: stock } = useStock()
const detail = useDetail()

const views = { products: 'Товары', marketplaces: 'Площадки', cells: 'Товар и площадка' } as const
const view = ref<keyof typeof views>('products')
const name = (row: Figures) => [row.product_id && row.product, row.marketplace && marketplaceName(row.marketplace)].filter(Boolean).join(', ')

/** Сумма, по нажатию на которую открываются её операции. */
const amount = (metric: Metric): Column<Figures> => ({
  accessorKey: metric,
  header: METRIC_LABELS[metric],
  numeric: true,
  cell: ({ row: { original: row } }) => h('button', {
    class: ['underline decoration-dotted decoration-muted-foreground/50 underline-offset-4 hover:decoration-foreground',
      metric === 'profit' && 'font-medium', row[metric] < 0 && 'text-destructive'],
    onClick: () => { detail.value = { metric, product_id: row.product_id, marketplace: row.marketplace, context: name(row) } },
  }, money(row[metric])),
})
const columns = computed<Column<Figures>[]>(() => [
  { id: 'name', accessorFn: name, header: views[view.value] },
  { accessorKey: 'units', header: 'Продано', numeric: true, cell: ({ row }) => pieces(row.original.units) },
  amount('revenue'), amount('cogs'), amount('expenses'), amount('profit'),
  { accessorKey: 'margin', header: 'Маржа', numeric: true, cell: ({ row }) => margin(row.original.margin) },
])

const stockByProduct = computed(() => {
  const products = new Map<string, { quantity: number, cost: number }>()
  for (const batch of stock.value?.batches ?? []) {
    const item = products.get(batch.product) ?? { quantity: 0, cost: 0 }
    products.set(batch.product, { quantity: item.quantity + batch.remaining, cost: item.cost + batch.remaining_cost })
  }
  return [...products].sort((a, b) => b[1].cost - a[1].cost)
})
</script>

<template>
  <p v-if="error" class="text-destructive">{{ errorText(error) }}</p>
  <Skeleton v-else-if="!data" class="h-96" />
  <div v-else class="space-y-6">
    <p v-if="data.total.uncosted_units > 0" role="alert" class="flex gap-2 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950">
      <TriangleAlert class="size-5 shrink-0" />
      Для {{ pieces(data.total.uncosted_units) }} из продаж не нашлось поступления. Себестоимость занижена, а прибыль завышена: добавьте недостающее поступление.
    </p>

    <section class="rounded-xl border bg-card p-5" aria-label="Главные показатели">
      <div class="flex flex-wrap items-end justify-between gap-x-10 gap-y-5">
        <button class="rounded-md text-left focus-visible:ring-3" @click="detail = { metric: 'profit' }">
          <span class="text-sm text-muted-foreground">Прибыль</span>
          <span class="block text-5xl font-semibold tracking-tight" :class="data.total.profit < 0 && 'text-destructive'">{{ money(data.total.profit) }}</span>
          <span class="text-sm text-muted-foreground">маржа {{ margin(data.total.margin) }}</span>
        </button>
        <div class="flex flex-wrap items-end gap-x-4 gap-y-3">
          <template v-for="(metric, i) in (['revenue', 'cogs', 'expenses'] as const)" :key="metric">
            <span v-if="i" class="pb-0.5 text-2xl text-muted-foreground" aria-hidden="true">−</span>
            <button class="rounded-md text-left hover:bg-muted focus-visible:ring-3" @click="detail = { metric }">
              <span class="text-sm text-muted-foreground">{{ METRIC_LABELS[metric] }}</span>
              <span class="block text-2xl font-medium">{{ money(data.total[metric]) }}</span>
            </button>
          </template>
        </div>
        <NuxtLink to="/stock" class="rounded-md border-l pl-6 hover:bg-muted">
          <span class="text-sm text-muted-foreground">Деньги в остатках</span>
          <span class="block text-2xl font-medium">{{ money(data.stock.cost) }}</span>
        </NuxtLink>
      </div>
    </section>

    <Card>
      <CardHeader class="max-sm:flex max-sm:flex-col">
        <CardTitle>Что приносит прибыль</CardTitle>
        <CardDescription>Нажмите на сумму, чтобы увидеть операции, из которых она сложилась</CardDescription>
        <CardAction class="flex flex-wrap gap-1 max-sm:self-start">
          <Button v-for="(label, key) in views" :key="key" size="sm" :variant="view === key ? 'secondary' : 'ghost'" :aria-pressed="view === key" @click="view = key">{{ label }}</Button>
        </CardAction>
      </CardHeader>
      <CardContent>
        <DataTable :key="view" :rows="data[view]" :columns="columns" empty="За этот период продаж нет" />
      </CardContent>
    </Card>

    <div class="grid gap-6 lg:grid-cols-5">
      <Card class="lg:col-span-3">
        <CardHeader><CardTitle>Где самые высокие расходы</CardTitle></CardHeader>
        <CardContent><ExpensesChart :total="data.total" :cells="data.cells" /></CardContent>
      </Card>
      <Card class="lg:col-span-2">
        <CardHeader>
          <CardTitle>Остатки на складе</CardTitle>
          <CardDescription>По цене закупки, на конец периода</CardDescription>
        </CardHeader>
        <CardContent>
          <p v-if="!stockByProduct.length" class="text-muted-foreground">Остатков нет</p>
          <div v-for="[product, item] in stockByProduct" :key="product" class="flex justify-between border-b py-2 last:border-0">
            <span>{{ product }} <span class="text-muted-foreground">{{ pieces(item.quantity) }}</span></span>
            <span class="font-medium">{{ money(item.cost) }}</span>
          </div>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
