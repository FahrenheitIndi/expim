const currency = { style: 'currency', currency: 'RUB' } as const
const whole = new Intl.NumberFormat('ru-RU', { ...currency, maximumFractionDigits: 0 })
const exact = new Intl.NumberFormat('ru-RU', currency)
const percent = new Intl.NumberFormat('ru-RU', { maximumFractionDigits: 1 })

/** Сервер передаёт деньги целым числом копеек. Копейки показываем, только если они есть. */
export const money = (kopecks: number) => (kopecks % 100 ? exact : whole).format(kopecks / 100)
export const margin = (value: number | null) => value === null ? '—' : `${percent.format(value)} %`
export const date = (iso: string) => iso.split('-').reverse().join('.')
export const pieces = (n: number) => `${n} шт.`
export const marketplaceName = (code: string) => ({ ozon: 'Ozon', wb: 'Wildberries' })[code] ?? code

/** «1 500,50» → 150050. Возвращает NaN, если введено не число. */
export function toKopecks(value: string | number) {
  const text = String(value).replace(/\s/g, '').replace(',', '.')
  return text === '' ? Number.NaN : Math.round(Number(text) * 100)
}
