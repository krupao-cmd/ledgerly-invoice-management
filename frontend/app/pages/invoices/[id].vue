<script setup lang="ts">
import type { ApiResource, Invoice } from '~/types/invoice'
import { formatDate, formatDateTime, formatMoney, supplierInitials } from '~/utils/format'

const route = useRoute()
const { data: response, status, error, refresh } = await useFetch<ApiResource<Invoice>>(
  `${useApiBase()}/invoices/${route.params.id}`,
  {
    key: `invoice-${route.params.id}`,
    headers: { Accept: 'application/json' },
  },
)
const invoice = computed(() => response.value?.data)

useSeoMeta({ title: () => invoice.value ? `${invoice.value.number} · Ledgerly` : 'Інвойс · Ledgerly' })

function updateInvoice(updated: Invoice): void {
  response.value = { data: updated }
}
</script>

<template>
  <section>
    <NuxtLink to="/invoices" class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-brand transition hover:-translate-x-1 hover:text-brand-dark">
      <span aria-hidden="true">←</span> До реєстру
    </NuxtLink>

    <div v-if="status === 'pending'" class="space-y-5" aria-live="polite">
      <div class="h-64 animate-pulse rounded-[30px] bg-brand/10" />
      <div class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
        <div class="h-80 animate-pulse rounded-[24px] bg-cream" />
        <div class="h-80 animate-pulse rounded-[24px] bg-cream" />
      </div>
    </div>

    <div v-else-if="error" class="rounded-[24px] border border-rose-200 bg-rose-50 p-6 text-rose-950" role="alert">
      <h1 class="text-lg font-semibold">Інвойс недоступний</h1>
      <p class="mt-1 text-sm text-rose-700">Можливо, його видалили або API тимчасово не відповідає.</p>
      <button class="mt-4 text-sm font-semibold underline" type="button" @click="refresh()">Повторити</button>
    </div>

    <template v-else-if="invoice">
      <header class="relative mb-6 overflow-hidden rounded-[30px] bg-brand px-6 py-7 text-white shadow-[0_24px_70px_rgb(24_60_43/0.18)] sm:px-9 sm:py-9">
        <div class="absolute -right-16 -top-28 size-72 rounded-full border-[48px] border-white/[0.045]" aria-hidden="true" />
        <div class="absolute bottom-0 right-[22%] h-20 w-px rotate-[28deg] bg-white/10" aria-hidden="true" />

        <div class="relative grid gap-8 md:grid-cols-[1fr_auto] md:items-end">
          <div>
            <div class="flex flex-wrap items-center gap-3">
              <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/50">Інвойс · запис #{{ invoice.id }}</p>
              <StatusBadge :status="invoice.status" />
            </div>
            <h1 class="mt-4 text-4xl font-semibold tracking-[-0.035em] sm:text-5xl">{{ invoice.number }}</h1>

            <div class="mt-7 flex items-center gap-3">
              <span class="grid size-11 place-items-center rounded-2xl bg-white/10 text-xs font-bold tracking-wide text-white">
                {{ supplierInitials(invoice.supplier_name) }}
              </span>
              <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-white/45">Постачальник</p>
                <p class="mt-1 font-semibold">{{ invoice.supplier_name }}</p>
              </div>
            </div>
          </div>

          <div class="border-t border-white/15 pt-5 md:min-w-64 md:border-l md:border-t-0 md:pl-8 md:pt-0">
            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/50">До сплати</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums text-[#ffb096] sm:text-4xl">{{ formatMoney(invoice.gross_amount, invoice.currency) }}</p>
            <p class="mt-3 text-sm text-white/65">Строк — <span class="font-semibold text-white">{{ formatDate(invoice.due_date) }}</span></p>
          </div>
        </div>
      </header>

      <div class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-start">
        <article class="overflow-hidden rounded-[24px] border border-black/8 bg-cream shadow-[0_16px_45px_rgb(32_42_36/0.05)]">
          <div class="flex items-start justify-between gap-5 border-b border-black/8 px-6 py-5 sm:px-8">
            <div>
              <p class="text-[11px] font-bold uppercase tracking-[0.17em] text-accent-dark">Документ</p>
              <h2 class="mt-1 text-xl font-semibold tracking-tight">Деталі інвойсу</h2>
            </div>
            <span class="rounded-full bg-black/[0.045] px-3 py-1.5 text-xs font-semibold text-stone-500">{{ invoice.currency }}</span>
          </div>

          <div class="p-6 sm:p-8">
            <dl class="grid gap-x-10 gap-y-6 sm:grid-cols-2">
              <div>
                <dt class="text-xs font-semibold text-stone-400">Постачальник</dt>
                <dd class="mt-1.5 font-semibold">{{ invoice.supplier_name }}</dd>
              </div>
              <div>
                <dt class="text-xs font-semibold text-stone-400">Податковий номер</dt>
                <dd class="mt-1.5 font-medium tabular-nums">{{ invoice.supplier_tax_id }}</dd>
              </div>
              <div>
                <dt class="text-xs font-semibold text-stone-400">Дата виставлення</dt>
                <dd class="mt-1.5 font-medium">{{ formatDate(invoice.issue_date) }}</dd>
              </div>
              <div>
                <dt class="text-xs font-semibold text-stone-400">Строк оплати</dt>
                <dd class="mt-1.5 font-medium">{{ formatDate(invoice.due_date) }}</dd>
              </div>
            </dl>

            <div class="my-7 h-px bg-black/8" />

            <dl class="space-y-3">
              <div class="flex items-center justify-between gap-4">
                <dt class="text-sm text-stone-500">Сума без ПДВ</dt>
                <dd class="font-medium tabular-nums">{{ formatMoney(invoice.net_amount, invoice.currency) }}</dd>
              </div>
              <div class="flex items-center justify-between gap-4">
                <dt class="text-sm text-stone-500">ПДВ</dt>
                <dd class="font-medium tabular-nums">{{ formatMoney(invoice.vat_amount, invoice.currency) }}</dd>
              </div>
              <div class="flex items-center justify-between gap-4 border-t border-dashed border-black/12 pt-4">
                <dt class="font-semibold">Разом</dt>
                <dd class="text-xl font-semibold tabular-nums text-brand">{{ formatMoney(invoice.gross_amount, invoice.currency) }}</dd>
              </div>
            </dl>
          </div>

          <footer class="grid gap-3 border-t border-black/8 bg-black/[0.022] px-6 py-4 text-xs text-stone-400 sm:grid-cols-2 sm:px-8">
            <span>Створено: {{ formatDateTime(invoice.created_at) }}</span>
            <span class="sm:text-right">Оновлено: {{ formatDateTime(invoice.updated_at) }}</span>
          </footer>
        </article>

        <InvoiceEditForm :invoice="invoice" @saved="updateInvoice" />
      </div>
    </template>
  </section>
</template>
