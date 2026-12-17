<script setup lang="ts">
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

const period = usePeriod()
// Местная дата: toISOString() ночью вернул бы вчерашний день
const iso = (d: Date) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
const now = new Date()
const presets = [
  { label: 'Всё время', from: '', to: '' },
  { label: 'Этот месяц', from: iso(new Date(now.getFullYear(), now.getMonth(), 1)), to: iso(new Date(now.getFullYear(), now.getMonth() + 1, 0)) },
  { label: '7 дней', from: iso(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 6)), to: iso(now) },
]
const active = (p: typeof presets[number]) => p.from === period.value.from && p.to === period.value.to
</script>

<template>
  <div class="flex flex-wrap items-center gap-2">
    <Button
      v-for="p in presets" :key="p.label" size="sm" :variant="active(p) ? 'default' : 'outline'"
      :aria-pressed="active(p)" @click="period = { from: p.from, to: p.to }"
    >
      {{ p.label }}
    </Button>
    <Input v-model="period.from" type="date" aria-label="Начало периода" :max="period.to || undefined" class="h-8 w-36 bg-card" />
    <span class="text-muted-foreground">–</span>
    <Input v-model="period.to" type="date" aria-label="Конец периода" :min="period.from || undefined" class="h-8 w-36 bg-card" />
  </div>
</template>
