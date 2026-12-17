<script setup lang="ts">
import type { Column } from '@/lib/table'
import type { Batch } from '@/lib/types'
import { date, money, pieces } from '@/lib/format'
import DataTable from '@/components/app/DataTable.vue'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'

const { data, error } = useStock()
const period = usePeriod()

const columns: Column<Batch>[] = [
  { accessorKey: 'product', header: 'Товар' },
  { accessorKey: 'received_on', header: 'Партия от', cell: ({ row }) => date(row.original.received_on) },
  { accessorKey: 'remaining', header: 'Осталось', numeric: true, cell: ({ row }) => `${row.original.remaining} из ${row.original.quantity}` },
  { accessorKey: 'unit_cost', header: 'Цена закупки', numeric: true, cell: ({ row }) => money(row.original.unit_cost) },
  { accessorKey: 'remaining_cost', header: 'Стоимость остатка', numeric: true, cell: ({ row }) => money(row.original.remaining_cost) },
]
</script>

<template>
  <p v-if="error" class="text-destructive">{{ errorText(error) }}</p>
  <Skeleton v-else-if="!data" class="h-96" />
  <Card v-else>
    <CardHeader>
      <CardTitle class="text-2xl">{{ money(data.cost) }} в товаре, {{ pieces(data.quantity) }}</CardTitle>
      <CardDescription>
        Непроданные партии по цене закупки {{ period.to ? `на ${date(period.to)}` : 'на сегодня' }}. Первой спишется самая ранняя партия товара.
      </CardDescription>
    </CardHeader>
    <CardContent><DataTable :rows="data.batches" :columns="columns" empty="Остатков нет" /></CardContent>
  </Card>
</template>
