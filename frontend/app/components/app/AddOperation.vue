<script setup lang="ts">
import { toKopecks } from '@/lib/format'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet'

const props = defineProps<{ kind: 'sales' | 'receipts' }>()
const isSale = props.kind === 'sales'
const title = isSale ? 'Добавить продажу' : 'Добавить поступление'

const open = ref(false)
const { data: catalog } = useCatalog()
const { mutate, isPending, error, reset } = useSave(props.kind)

const blank = () => ({ product: '', marketplace: 'ozon', date: '', quantity: '1', price: '', commission: '0', logistics: '0', advertising: '0' })
const form = reactive(blank())
watch(open, () => reset())

const moneyFields = isSale
  ? [['price', 'Цена за единицу, ₽'], ['commission', 'Комиссия за всю продажу, ₽'], ['logistics', 'Логистика за всю продажу, ₽'], ['advertising', 'Реклама за всю продажу, ₽']] as const
  : [['price', 'Цена закупки за единицу, ₽']] as const

function submit() {
  const common = { product_id: Number(form.product), quantity: Number(form.quantity) }
  mutate(isSale
    ? {
        ...common, marketplace: form.marketplace, sold_on: form.date, unit_price: toKopecks(form.price),
        commission: toKopecks(form.commission), logistics: toKopecks(form.logistics), advertising: toKopecks(form.advertising),
      }
    : { ...common, received_on: form.date, unit_cost: toKopecks(form.price) }, {
    onSuccess: () => {
      Object.assign(form, blank())
      open.value = false
    },
  })
}
</script>

<template>
  <Sheet v-model:open="open">
    <SheetTrigger as-child>
      <Button :variant="isSale ? 'default' : 'outline'" size="sm">{{ title }}</Button>
    </SheetTrigger>
    <SheetContent class="w-full overflow-y-auto sm:max-w-md">
      <SheetHeader>
        <SheetTitle>{{ title }}</SheetTitle>
        <SheetDescription>Можно указать прошлую дату: себестоимость более поздних продаж пересчитается.</SheetDescription>
      </SheetHeader>
      <form class="space-y-4 px-4 pb-6" @submit.prevent="submit">
        <div class="space-y-1.5">
          <Label :for="`${kind}-product`">Товар</Label>
          <NativeSelect :id="`${kind}-product`" v-model="form.product" required>
            <NativeSelectOption value="" disabled>Выберите товар</NativeSelectOption>
            <NativeSelectOption v-for="p in catalog?.products" :key="p.id" :value="String(p.id)">{{ p.name }}</NativeSelectOption>
          </NativeSelect>
        </div>
        <div v-if="isSale" class="space-y-1.5">
          <Label :for="`${kind}-marketplace`">Площадка</Label>
          <NativeSelect :id="`${kind}-marketplace`" v-model="form.marketplace" required>
            <NativeSelectOption v-for="m in catalog?.marketplaces" :key="m.code" :value="m.code">{{ m.name }}</NativeSelectOption>
          </NativeSelect>
        </div>
        <div class="space-y-1.5">
          <Label :for="`${kind}-date`">Дата</Label>
          <Input :id="`${kind}-date`" v-model="form.date" type="date" required />
        </div>
        <div class="space-y-1.5">
          <Label :for="`${kind}-quantity`">Количество, шт.</Label>
          <Input :id="`${kind}-quantity`" v-model="form.quantity" type="number" min="1" step="1" required />
        </div>
        <div v-for="[key, label] in moneyFields" :key="key" class="space-y-1.5">
          <Label :for="`${kind}-${key}`">{{ label }}</Label>
          <Input :id="`${kind}-${key}`" v-model="form[key]" inputmode="decimal" required />
        </div>
        <p v-if="error" role="alert" class="text-sm text-destructive">{{ errorText(error) }}</p>
        <Button type="submit" :disabled="isPending">{{ isPending ? 'Сохраняем…' : title }}</Button>
      </form>
    </SheetContent>
  </Sheet>
</template>
