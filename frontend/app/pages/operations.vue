<script setup lang="ts">
import type { Column } from '@/lib/table'
import type { Batch, Sale } from '@/lib/types'
import { date, marketplaceName, money, pieces } from '@/lib/format'
import AddOperation from '@/components/app/AddOperation.vue'
import DataTable from '@/components/app/DataTable.vue'
import { Badge } from '@/components/ui/badge'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'

const { data, error } = useJournal()
const SOURCES = { demo: 'Тестовые данные', manual: 'Вручную', import: 'Импорт' }

const sum = <T>(key: keyof T & string, header: string): Column<T> => ({
  accessorKey: key, header, numeric: true, cell: ({ getValue }) => money(getValue()),
} as Column<T>)

const sales: Column<Sale>[] = [
  { accessorKey: 'sold_on', header: 'Дата', cell: ({ row }) => date(row.original.sold_on) },
  { accessorKey: 'product', header: 'Товар' },
  { accessorKey: 'marketplace', header: 'Площадка', cell: ({ row }) => marketplaceName(row.original.marketplace) },
  { accessorKey: 'quantity', header: 'Кол-во', numeric: true },
  sum('unit_price', 'Цена'), sum('revenue', 'Выручка'),
  {
    accessorKey: 'cogs', header: 'Себестоимость', numeric: true,
    cell: ({ row }) => row.original.uncosted_units > 0
      ? h(Badge, { variant: 'destructive' }, () => `Нет себестоимости: ${pieces(row.original.uncosted_units)}`)
      : money(row.original.cogs),
  },
  sum('expenses', 'Расходы'), sum('profit', 'Прибыль'),
  { accessorKey: 'source', header: 'Источник', cell: ({ row }) => SOURCES[row.original.source] },
]
const receipts: Column<Batch>[] = [
  { accessorKey: 'received_on', header: 'Дата', cell: ({ row }) => date(row.original.received_on) },
  { accessorKey: 'product', header: 'Товар' },
  { accessorKey: 'quantity', header: 'Поступило', numeric: true },
  { accessorKey: 'remaining', header: 'Осталось', numeric: true },
  sum('unit_cost', 'Цена закупки'),
  { id: 'total', header: 'Сумма', numeric: true, accessorFn: row => row.quantity * row.unit_cost, cell: ({ getValue }) => money(getValue()) },
]
</script>

<template>
  <p v-if="error" class="text-destructive">{{ errorText(error) }}</p>
  <Skeleton v-else-if="!data" class="h-96" />
  <div v-else class="space-y-6">
    <Card>
      <CardHeader>
        <CardTitle>Продажи</CardTitle>
        <CardAction><AddOperation kind="sales" /></CardAction>
      </CardHeader>
      <CardContent><DataTable :rows="data.sales" :columns="sales" empty="За этот период продаж нет" /></CardContent>
    </Card>
    <Card>
      <CardHeader>
        <CardTitle>Поступления</CardTitle>
        <CardAction><AddOperation kind="receipts" /></CardAction>
      </CardHeader>
      <CardContent><DataTable :rows="data.receipts" :columns="receipts" empty="За этот период поступлений нет" /></CardContent>
    </Card>
  </div>
</template>
