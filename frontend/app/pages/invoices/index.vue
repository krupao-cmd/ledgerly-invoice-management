<script setup lang="ts">
import type { InvoiceStatus, PaginatedInvoices } from '~/types/invoice'
import { formatDate, formatMoney, supplierInitials } from '~/utils/format'

useSeoMeta({ title: 'Інвойси · Ledgerly' })

type StatusFilter = InvoiceStatus | 'all'
type InvoiceSort = 'newest' | 'oldest' | 'due_soon' | 'due_late' | 'amount_desc' | 'amount_asc' | 'status_attention' | 'supplier_asc'

const pageNumber = ref(1)
const statusFilter = ref<StatusFilter>('all')
const invoiceSort = ref<InvoiceSort>('newest')
const requestUrl = computed(() => {
  const query = new URLSearchParams({
    page: String(pageNumber.value),
    sort: invoiceSort.value,
  })

  if (statusFilter.value !== 'all') query.set('status', statusFilter.value)

  return `${useApiBase()}/invoices?${query}`
})
const { data: page, status, error, refresh } = await useFetch<PaginatedInvoices>(requestUrl, {
  key: computed(() => `invoices-${pageNumber.value}-${statusFilter.value}-${invoiceSort.value}`),
  headers: { Accept: 'application/json' },
})

watch([statusFilter, invoiceSort], () => {
  pageNumber.value = 1
})

const invoices = computed(() => page.value?.data ?? [])
const pendingCount = computed(() => page.value?.status_counts.pending ?? 0)
const totalInvoices = computed(() => page.value
  ? Object.values(page.value.status_counts).reduce((total, count) => total + count, 0)
  : 0)
const statusFilters: { value: StatusFilter, label: string }[] = [
  { value: 'all', label: 'Усі' },
  { value: 'pending', label: 'На розгляді' },
  { value: 'approved', label: 'Схвалені' },
  { value: 'rejected', label: 'Відхилені' },
]
const statusCounts = computed(() => ({
  all: totalInvoices.value,
  pending: page.value?.status_counts.pending ?? 0,
  approved: page.value?.status_counts.approved ?? 0,
  rejected: page.value?.status_counts.rejected ?? 0,
}))
</script>

<template>
  <section>
    <header class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
      <div class="max-w-3xl">
        <p class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-brand">
          <span class="h-px w-7 bg-accent" />
          Робочий реєстр
        </p>
        <h1 class="text-3xl font-semibold leading-[1.08] tracking-[-0.035em] text-ink sm:text-4xl">
          Рахунки, які потребують уваги
        </h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-stone-500">
          Суми, строки й рішення по постачальниках в одному реєстрі.
        </p>
      </div>

      <div class="rounded-[20px] bg-brand px-5 py-4 text-white shadow-[0_14px_35px_rgb(24_60_43/0.13)]">
        <div class="grid min-w-64 grid-cols-2 gap-5">
          <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/55">У реєстрі</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ totalInvoices }}</p>
          </div>
          <div class="border-l border-white/15 pl-5">
            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-white/55">Очікують</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-[#ffad91]">{{ pendingCount }}</p>
          </div>
        </div>
      </div>
    </header>

    <div class="mb-3 mt-7 flex items-center justify-between gap-4">
      <div class="flex items-baseline gap-3">
        <h2 class="text-xl font-semibold tracking-tight">Останні інвойси</h2>
        <p class="hidden text-sm text-stone-400 lg:block">Натисніть на рядок, щоб відкрити документ</p>
      </div>
      <div class="flex shrink-0 gap-2">
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-full border border-black/10 bg-cream px-3.5 py-2.5 text-sm font-semibold text-brand shadow-sm transition hover:-translate-y-0.5 hover:border-brand/30 disabled:cursor-wait disabled:opacity-60"
          :disabled="status === 'pending'"
          aria-label="Оновити список"
          @click="refresh()"
        >
          <span class="text-base" aria-hidden="true">↻</span>
        </button>
        <NuxtLink to="/invoices/create" class="inline-flex items-center gap-2 rounded-full bg-accent px-4 py-2.5 text-sm font-bold text-white shadow-[0_6px_18px_rgb(233_111_71/0.18)] transition hover:-translate-y-0.5 hover:bg-accent-dark">
          <span aria-hidden="true">＋</span>
          <span class="hidden sm:inline">Новий інвойс</span>
          <span class="sm:hidden">Новий</span>
        </NuxtLink>
      </div>
    </div>

    <div v-if="status === 'pending'" class="overflow-hidden rounded-[24px] border border-black/8 bg-cream" aria-live="polite">
      <div v-for="row in 4" :key="row" class="flex animate-pulse items-center gap-4 border-b border-black/6 p-5 last:border-0">
        <div class="size-11 shrink-0 rounded-2xl bg-stone-200" />
        <div class="h-5 flex-1 rounded bg-stone-100" />
        <div class="h-5 w-24 rounded bg-stone-100" />
      </div>
    </div>

    <div v-else-if="error" class="rounded-[24px] border border-rose-200 bg-rose-50 p-6 text-rose-950" role="alert">
      <h2 class="font-semibold">Не вдалося завантажити інвойси</h2>
      <p class="mt-1 text-sm text-rose-700">Перевірте з’єднання з API та спробуйте ще раз.</p>
      <button type="button" class="mt-4 text-sm font-semibold underline" @click="refresh()">Повторити</button>
    </div>

    <div v-else-if="totalInvoices">
      <div class="mb-3 rounded-[18px] border border-black/8 bg-cream/85 p-2 shadow-sm backdrop-blur sm:flex sm:items-center sm:justify-between sm:gap-4">
        <div class="flex gap-1 overflow-x-auto pb-2 sm:pb-0" aria-label="Фільтр за статусом">
          <button
            v-for="filter in statusFilters"
            :key="filter.value"
            type="button"
            class="shrink-0 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
            :class="statusFilter === filter.value ? 'bg-brand text-white shadow-sm' : 'text-stone-600 hover:bg-white'"
            :aria-pressed="statusFilter === filter.value"
            @click="statusFilter = filter.value"
          >
            {{ filter.label }} <span class="ml-1 opacity-55">{{ statusCounts[filter.value] }}</span>
          </button>
        </div>

        <div class="mt-2 flex items-center gap-2 border-t border-black/6 pt-2 sm:mt-0 sm:border-0 sm:pt-0">
          <label for="invoice-sort" class="shrink-0 text-xs font-bold uppercase tracking-[0.12em] text-stone-400">Сортування</label>
          <select id="invoice-sort" v-model="invoiceSort" class="soft-select soft-select--compact min-w-0 flex-1 sm:w-52">
            <option value="newest">Нові спочатку</option>
            <option value="oldest">Старі спочатку</option>
            <option value="due_soon">Сплатити раніше</option>
            <option value="due_late">Сплатити пізніше</option>
            <option value="amount_desc">Сума: від більшої</option>
            <option value="amount_asc">Сума: від меншої</option>
            <option value="status_attention">Статус: потребують уваги</option>
            <option value="supplier_asc">Постачальник: А–Я</option>
          </select>
        </div>
      </div>

      <div v-if="invoices.length" class="overflow-hidden rounded-[24px] border border-black/8 bg-cream shadow-[0_16px_45px_rgb(32_42_36/0.06)]">
        <div class="hidden grid-cols-[1.7fr_0.8fr_0.7fr_0.6fr] gap-5 border-b border-black/8 bg-black/[0.025] px-5 py-2.5 text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400 md:grid">
          <span>Постачальник / номер</span>
          <span>Сума</span>
          <span>Статус</span>
          <span class="text-right">Сплатити до</span>
        </div>

        <NuxtLink
          v-for="invoice in invoices"
          :key="invoice.id"
          :to="`/invoices/${invoice.id}`"
          class="group grid gap-3 border-b border-black/6 px-5 py-3.5 transition last:border-0 hover:bg-[#f8f3e9] focus:bg-[#f8f3e9] md:grid-cols-[1.7fr_0.8fr_0.7fr_0.6fr] md:items-center md:gap-5"
        >
          <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-brand/9 text-[11px] font-bold tracking-wide text-brand transition group-hover:-rotate-2 group-hover:bg-brand group-hover:text-white">
              {{ supplierInitials(invoice.supplier_name) }}
            </span>
            <span class="min-w-0">
              <span class="block truncate font-semibold text-ink">{{ invoice.supplier_name }}</span>
              <span class="mt-0.5 block text-xs font-semibold tracking-wide text-stone-400">{{ invoice.number }}</span>
            </span>
          </div>

          <div>
            <span class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-stone-400 md:hidden">Сума</span>
            <span class="font-semibold tabular-nums text-ink">{{ formatMoney(invoice.gross_amount, invoice.currency) }}</span>
          </div>

          <div><StatusBadge :status="invoice.status" /></div>

          <div class="flex items-end justify-between gap-3 md:block md:text-right">
            <span class="text-[10px] font-bold uppercase tracking-wider text-stone-400 md:hidden">Сплатити до</span>
            <span class="text-sm font-medium text-stone-600">{{ formatDate(invoice.due_date) }}</span>
          </div>
        </NuxtLink>

        <footer v-if="page" class="flex flex-col gap-3 border-t border-black/8 bg-black/[0.018] px-5 py-4 text-sm sm:flex-row sm:items-center sm:justify-between md:px-6">
          <span class="text-stone-500">Показано {{ page.from ?? 0 }}–{{ page.to ?? 0 }} з {{ page.total }}</span>
          <div class="flex items-center justify-between gap-2 sm:justify-end">
            <button
              type="button"
              class="rounded-full border border-black/10 bg-white px-3.5 py-2 font-semibold transition hover:border-brand/30 disabled:cursor-not-allowed disabled:opacity-35"
              :disabled="page.current_page === 1"
              @click="pageNumber--"
            >
              ← Назад
            </button>
            <span class="min-w-24 text-center text-xs font-semibold text-stone-500">{{ page.current_page }} / {{ page.last_page }}</span>
            <button
              type="button"
              class="rounded-full border border-black/10 bg-white px-3.5 py-2 font-semibold transition hover:border-brand/30 disabled:cursor-not-allowed disabled:opacity-35"
              :disabled="page.current_page === page.last_page"
              @click="pageNumber++"
            >
              Далі →
            </button>
          </div>
        </footer>
      </div>

      <div v-else class="rounded-[24px] border border-dashed border-black/15 bg-cream/70 p-10 text-center">
        <h3 class="font-semibold">Інвойсів із таким статусом немає</h3>
        <button type="button" class="mt-2 text-sm font-semibold text-brand underline" @click="statusFilter = 'all'">Показати всі</button>
      </div>
    </div>

    <div v-else class="rounded-[24px] border border-dashed border-black/15 bg-cream/70 p-12 text-center">
      <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand/8 text-xl" aria-hidden="true">＋</span>
      <h2 class="mt-4 font-semibold">У реєстрі поки порожньо</h2>
      <p class="mt-1 text-sm text-stone-500">Створені через API інвойси з’являться тут автоматично.</p>
    </div>
  </section>
</template>
