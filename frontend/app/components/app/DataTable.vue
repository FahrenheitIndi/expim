<script setup lang="ts" generic="T">
import { FlexRender, useTable } from '@tanstack/vue-table'
import { ArrowDown, ArrowUp } from '@lucide/vue'
import type { Column } from '@/lib/table'
import { features } from '@/lib/table'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'

const props = defineProps<{ rows: T[], columns: Column<T>[], empty: string }>()

const table = useTable({
  features,
  columns: props.columns,
  data: computed(() => props.rows as (T & Record<string, unknown>)[]),
})
const numeric = (def: unknown) => (def as { numeric?: boolean }).numeric ? 'text-right' : ''
const ariaSort = (sorted: false | 'asc' | 'desc') => sorted === 'asc' ? 'ascending' : sorted === 'desc' ? 'descending' : 'none'
</script>

<template>
  <Table>
    <TableHeader>
      <TableRow v-for="group in table.getHeaderGroups()" :key="group.id" class="hover:bg-transparent">
        <TableHead
          v-for="header in group.headers" :key="header.id"
          :class="numeric(header.column.columnDef)" :aria-sort="ariaSort(header.column.getIsSorted())"
        >
          <button class="inline-flex items-center gap-1 hover:text-foreground" @click="header.column.toggleSorting()">
            <FlexRender :header="header" />
            <ArrowUp v-if="header.column.getIsSorted() === 'asc'" class="size-3" />
            <ArrowDown v-else-if="header.column.getIsSorted() === 'desc'" class="size-3" />
          </button>
        </TableHead>
      </TableRow>
    </TableHeader>
    <TableBody>
      <TableRow v-for="row in table.getRowModel().rows" :key="row.id">
        <TableCell v-for="cell in row.getAllCells()" :key="cell.id" :class="numeric(cell.column.columnDef)">
          <FlexRender :cell="cell" />
        </TableCell>
      </TableRow>
      <TableRow v-if="!rows.length">
        <TableCell :colspan="columns.length" class="py-8 text-center text-muted-foreground">{{ empty }}</TableCell>
      </TableRow>
    </TableBody>
  </Table>
</template>
