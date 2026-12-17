import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import type { Batch, Catalog, ImportRun, Metric, Operation, Overview, Sale } from '@/lib/types'

/** Период общий для всех страниц. Пустая граница означает «без ограничения». */
export const usePeriod = () => useState('period', () => ({ from: '', to: '' }))

export interface Detail {
  metric: Metric
  product_id?: number | null
  marketplace?: string | null
  context?: string
}

/** Открытая детализация показателя. */
export const useDetail = () => useState<Detail | null>('detail', () => null)

function usePeriodQuery<T>(path: string) {
  const period = usePeriod()
  return useQuery({
    queryKey: [path, period],
    queryFn: () => $fetch<T>(`/api/${path}`, { query: { ...period.value } }),
    placeholderData: keepPreviousData,
  })
}

export const useOverview = () => usePeriodQuery<Overview>('overview')
export const useJournal = () => usePeriodQuery<{ sales: Sale[], receipts: Batch[] }>('journal')
export const useStock = () => usePeriodQuery<{ quantity: number, cost: number, batches: Batch[] }>('stock')

export const useCatalog = () => useQuery({
  queryKey: ['catalog'],
  queryFn: () => $fetch<Catalog>('/api/catalog'),
  staleTime: Infinity,
})

export function useOperations() {
  const period = usePeriod()
  const detail = useDetail()
  return useQuery({
    queryKey: ['operations', period, detail],
    queryFn: () => $fetch<{ rows: Operation[], total: number }>('/api/operations', {
      query: {
        ...period.value,
        metric: detail.value!.metric,
        product_id: detail.value!.product_id ?? '',
        marketplace: detail.value!.marketplace ?? '',
      },
    }),
    enabled: () => detail.value !== null,
  })
}

/** Любая запись меняет FIFO, поэтому обновляются все показатели. */
export function useSave(path: 'sales' | 'receipts') {
  const client = useQueryClient()
  return useMutation({
    mutationFn: (body: Record<string, unknown>) => $fetch(`/api/${path}`, { method: 'POST', body }),
    onSuccess: () => client.invalidateQueries(),
  })
}

export function useImports() {
  const client = useQueryClient()
  const runs = useQuery({
    queryKey: ['imports'],
    queryFn: () => $fetch<{ runs: ImportRun[] }>('/api/imports'),
    refetchInterval: query => query.state.data?.runs.some(run => run.status === 'running') ? 1000 : false,
  })
  const running = computed(() => runs.data.value?.runs.some(run => run.status === 'running') ?? false)
  // Импорт закончился: отчёты устарели
  watch(running, (now, before) => {
    if (before && !now) client.invalidateQueries({ predicate: query => query.queryKey[0] !== 'imports' })
  })
  const start = useMutation({
    mutationFn: (body: { marketplace: string, correction: boolean }) => $fetch('/api/imports', { method: 'POST', body }),
    onSettled: () => client.invalidateQueries({ queryKey: ['imports'] }),
  })
  return { runs, running, start }
}

export function errorText(error: unknown) {
  return (error as { data?: { error?: string } } | null)?.data?.error ?? 'Сервер не ответил, попробуйте ещё раз'
}
