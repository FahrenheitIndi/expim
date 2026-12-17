export type Metric = 'revenue' | 'cogs' | 'commission' | 'logistics' | 'advertising' | 'expenses' | 'profit'

export interface Figures extends Record<Metric, number> {
  product_id: number | null
  product: string | null
  marketplace: string | null
  units: number
  margin: number | null
  uncosted_units: number
}

export interface Overview {
  total: Figures
  products: Figures[]
  marketplaces: Figures[]
  cells: Figures[]
  stock: { quantity: number, cost: number }
}

export interface Operation {
  sale_id: number
  occurred_on: string
  product: string
  marketplace: string
  kind: Exclude<Metric, 'expenses' | 'profit'>
  quantity: number | null
  unit_amount: number | null
  amount: number
  receipt_id: number | null
  received_on: string | null
}

export interface Sale {
  id: number
  sold_on: string
  product: string
  marketplace: string
  source: 'demo' | 'manual' | 'import'
  quantity: number
  unit_price: number
  revenue: number
  cogs: number
  expenses: number
  profit: number
  uncosted_units: number
}

export interface Batch {
  id: number
  received_on: string
  product_id: number
  product: string
  quantity: number
  unit_cost: number
  remaining: number
  remaining_cost: number
}

export interface ImportRun {
  id: number
  marketplace: string
  status: 'running' | 'completed' | 'incomplete' | 'failed'
  expected_count: number | null
  error: string | null
  started_at: string
  created: number
  updated: number
  unchanged: number
  unmatched: number
}

export interface Catalog {
  products: { id: number, sku: string, name: string }[]
  marketplaces: { code: string, name: string }[]
}

export const METRIC_LABELS: Record<Metric, string> = {
  revenue: 'Выручка',
  cogs: 'Себестоимость',
  commission: 'Комиссия',
  logistics: 'Логистика',
  advertising: 'Реклама',
  expenses: 'Расходы',
  profit: 'Прибыль',
}
