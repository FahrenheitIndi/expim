<script setup lang="ts">
import DetailSheet from '@/components/app/DetailSheet.vue'
import PeriodFilter from '@/components/app/PeriodFilter.vue'

const links = [['/', 'Обзор'], ['/operations', 'Операции'], ['/stock', 'Остатки'], ['/imports', 'Импорт']] as const
const route = useRoute()
</script>

<template>
  <div class="min-h-dvh">
    <header class="border-b bg-card">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-3">
        <nav class="flex flex-wrap items-center gap-1 text-sm">
          <span class="mr-4 text-base font-semibold">EXPIM</span>
          <NuxtLink
            v-for="[to, label] in links" :key="to" :to="to"
            class="rounded-md px-3 py-1.5 text-muted-foreground hover:bg-muted hover:text-foreground"
            exact-active-class="bg-muted font-medium text-foreground!"
          >
            {{ label }}
          </NuxtLink>
        </nav>
        <PeriodFilter v-if="route.path !== '/imports'" />
      </div>
    </header>
    <main class="mx-auto max-w-6xl px-4 py-6">
      <NuxtPage />
    </main>
    <DetailSheet />
  </div>
</template>
