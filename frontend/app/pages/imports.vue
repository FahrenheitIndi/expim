<script setup lang="ts">
import type { Column } from '@/lib/table'
import type { ImportRun } from '@/lib/types'
import { marketplaceName } from '@/lib/format'
import DataTable from '@/components/app/DataTable.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'

const { runs, running, start } = useImports()
const { data: catalog } = useCatalog()
const correction = ref(false)

const STATUSES = { running: 'Идёт', completed: 'Загружено полностью', incomplete: 'Загружено не всё', failed: 'Ошибка' }
const columns: Column<ImportRun>[] = [
  { accessorKey: 'started_at', header: 'Запуск', cell: ({ row }) => new Date(row.original.started_at.replace(' ', 'T').replace(/([+-]\d\d)$/, '$1:00')).toLocaleString('ru-RU') },
  { accessorKey: 'marketplace', header: 'Площадка', cell: ({ row }) => marketplaceName(row.original.marketplace) },
  { accessorKey: 'status', header: 'Результат', cell: ({ row: { original: run } }) => run.error ? `${STATUSES[run.status]}: ${run.error}` : STATUSES[run.status] },
  { accessorKey: 'created', header: 'Новых', numeric: true },
  { accessorKey: 'updated', header: 'Изменено', numeric: true },
  { accessorKey: 'unchanged', header: 'Без изменений', numeric: true },
  { accessorKey: 'unmatched', header: 'Товар не найден', numeric: true },
]
</script>

<template>
  <Card>
    <CardHeader>
      <CardTitle>Импорт продаж с площадок</CardTitle>
      <CardDescription>
        Ответы API имитируются. Повторный импорт не создаёт дублей, а изменённые площадкой операции обновляются вместе с FIFO.
      </CardDescription>
    </CardHeader>
    <CardContent class="space-y-5">
      <div class="flex flex-wrap items-center gap-3">
        <Button v-for="m in catalog?.marketplaces" :key="m.code" size="sm" :disabled="running || start.isPending.value" @click="start.mutate({ marketplace: m.code, correction })">
          Загрузить {{ m.name }}
        </Button>
        <label class="flex items-center gap-2 text-sm">
          <input v-model="correction" type="checkbox" class="size-4 accent-primary">
          Площадка изменила прошлые операции
        </label>
      </div>
      <p v-if="start.error.value" role="alert" class="text-sm text-destructive">{{ errorText(start.error.value) }}</p>
      <DataTable :rows="runs.data.value?.runs ?? []" :columns="columns" empty="Импорт ещё не запускался" />
    </CardContent>
  </Card>
</template>
