import type { ColumnDef } from '@tanstack/vue-table'
import { createSortedRowModel, rowSortingFeature, sortFns, tableFeatures } from '@tanstack/vue-table'

export const features = tableFeatures({ rowSortingFeature, sortedRowModel: createSortedRowModel(), sortFns })

/** Столбец таблицы. Числовые столбцы выравниваются по правому краю. */
export type Column<T> = ColumnDef<typeof features, T & Record<string, unknown>, any> & { numeric?: boolean }
