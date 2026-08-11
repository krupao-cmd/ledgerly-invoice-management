<script setup lang="ts">
import { toTypedSchema } from '@vee-validate/zod'
import { useField, useForm } from 'vee-validate'
import { z } from 'zod'
import type { ApiResource, Invoice } from '~/types/invoice'
import { formatMoney } from '~/utils/format'

useSeoMeta({ title: 'Новий інвойс · Ledgerly' })

const MAX_INVOICE_AMOUNT = 999_999_999.99
const amountLimitMessage = 'Сума не може перевищувати 999 999 999,99'

const currencyOptions = [
  { code: 'UAH', name: 'Українська гривня' },
  { code: 'USD', name: 'Долар США' },
  { code: 'EUR', name: 'Євро' },
  { code: 'PLN', name: 'Польський злотий' },
] as const

const schema = toTypedSchema(z.object({
  number: z.string().trim().min(1, 'Вкажіть номер інвойсу').regex(/^[A-Z]{2,10}-\d{4}-\d{3,6}$/, 'Формат номера: INV-2026-005'),
  supplier_name: z.string().trim().min(1, 'Вкажіть назву постачальника').max(255, 'Не більше 255 символів'),
  supplier_tax_id: z.string().trim().min(1, 'Вкажіть податковий номер').regex(/^(?:\d{8}|\d{10})$/, 'Введіть 8 або 10 цифр без пробілів'),
  net_amount: z.preprocess(
    value => value === '' || value == null ? undefined : value,
    z.coerce.number({ message: 'Вкажіть суму без ПДВ' }).positive('Сума має бути більшою за нуль').max(MAX_INVOICE_AMOUNT, amountLimitMessage),
  ),
  vat_amount: z.preprocess(
    value => value === '' || value == null ? undefined : value,
    z.coerce.number({ message: 'Вкажіть суму ПДВ' }).min(0, 'ПДВ не може бути від’ємним').max(MAX_INVOICE_AMOUNT, amountLimitMessage),
  ),
  currency: z.string().refine(
    value => currencyOptions.some(option => option.code === value),
    'Оберіть валюту зі списку',
  ),
  issue_date: z.string().min(1, 'Оберіть дату виставлення'),
  due_date: z.string().min(1, 'Оберіть строк оплати'),
}).superRefine((values, context) => {
  if (values.net_amount + values.vat_amount > MAX_INVOICE_AMOUNT) {
    context.addIssue({
      code: 'custom',
      path: ['vat_amount'],
      message: 'Загальна сума не може перевищувати 999 999 999,99',
    })
  }

  if (values.issue_date && values.due_date && values.due_date < values.issue_date) {
    context.addIssue({
      code: 'custom',
      path: ['due_date'],
      message: 'Строк оплати не може бути раніше дати виставлення',
    })
  }
}))

const { handleSubmit, isSubmitting, meta, setErrors } = useForm({
  validationSchema: schema,
  initialValues: {
    number: '',
    supplier_name: '',
    supplier_tax_id: '',
    net_amount: undefined,
    vat_amount: undefined,
    currency: 'UAH',
    issue_date: '',
    due_date: '',
  },
})

const { value: number, errorMessage: numberError } = useField<string>('number')
const { value: supplierName, errorMessage: supplierNameError } = useField<string>('supplier_name')
const { value: supplierTaxId, errorMessage: supplierTaxIdError } = useField<string>('supplier_tax_id')
const { value: netAmount, errorMessage: netError } = useField<number>('net_amount')
const { value: vatAmount, errorMessage: vatError } = useField<number>('vat_amount')
const { value: currency, errorMessage: currencyError } = useField<string>('currency')
const { value: issueDate, errorMessage: issueDateError } = useField<string>('issue_date')
const { value: dueDate, errorMessage: dueDateError } = useField<string>('due_date')

const grossAmount = computed(() => Math.round((Number(netAmount.value || 0) + Number(vatAmount.value || 0)) * 100) / 100)
const currencyCode = computed(() => /^[a-z]{3}$/i.test(currency.value) ? currency.value.toUpperCase() : 'UAH')
const submitError = ref('')

const submit = handleSubmit(async (values) => {
  submitError.value = ''

  try {
    const response = await $fetch<ApiResource<Invoice>>(`${useApiBase()}/invoices`, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: {
        ...values,
        net_amount: values.net_amount.toFixed(2),
        vat_amount: values.vat_amount.toFixed(2),
        gross_amount: (values.net_amount + values.vat_amount).toFixed(2),
        currency: values.currency,
        status: 'pending',
      },
    })

    await navigateTo(`/invoices/${response.data.id}`)
  } catch (error: unknown) {
    const failure = error as { data?: { message?: string, errors?: Record<string, string[]> } }
    const errors = failure.data?.errors

    if (errors) {
      setErrors({
        number: errors.number?.[0] && 'Номер обов’язковий і має бути унікальним.',
        supplier_name: errors.supplier_name?.[0] && 'Перевірте назву постачальника.',
        supplier_tax_id: errors.supplier_tax_id?.[0] && 'Перевірте податковий номер.',
        net_amount: errors.net_amount?.[0] && 'Перевірте суму без ПДВ.',
        vat_amount: errors.vat_amount?.[0] && 'Перевірте суму ПДВ.',
        currency: errors.currency?.[0] && 'Оберіть валюту зі списку.',
        issue_date: errors.issue_date?.[0] && 'Перевірте дату виставлення.',
        due_date: errors.due_date?.[0] && 'Строк оплати має бути не раніше дати виставлення.',
      })
    }

    submitError.value = errors ? '' : 'Не вдалося створити інвойс. Спробуйте ще раз.'
  }
})
</script>

<template>
  <section class="mx-auto max-w-7xl">
    <NuxtLink to="/invoices" class="mb-6 inline-flex items-center gap-2 text-sm font-semibold text-brand transition hover:-translate-x-1 hover:text-brand-dark">
      <span aria-hidden="true">←</span> До реєстру
    </NuxtLink>

    <header class="mb-8 max-w-2xl">
      <p class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.2em] text-brand">
        <span class="h-px w-7 bg-accent" />
        Новий документ
      </p>
      <h1 class="text-4xl font-semibold tracking-[-0.035em] sm:text-5xl">Створити інвойс</h1>
      <p class="mt-3 leading-7 text-stone-600">Заповніть реквізити й перевірте підсумкову суму перед створенням.</p>
    </header>

    <form novalidate class="grid gap-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-start" @submit="submit">
      <div class="overflow-hidden rounded-[24px] border border-black/8 bg-cream shadow-[0_16px_45px_rgb(32_42_36/0.05)]">
        <div class="border-b border-black/8 px-6 py-5 sm:px-8">
          <p class="text-[11px] font-bold uppercase tracking-[0.17em] text-accent-dark">01 · Реквізити</p>
          <h2 class="mt-1 text-xl font-semibold tracking-tight">Документ і постачальник</h2>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
          <div>
            <label for="number" class="mb-1.5 block text-sm font-semibold">Номер інвойсу</label>
            <input id="number" v-model="number" required maxlength="22" autocomplete="off" placeholder="INV-2026-005" class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 uppercase shadow-sm transition placeholder:text-stone-300 focus:border-brand focus:ring-2 focus:ring-brand/10" :aria-invalid="Boolean(numberError)">
            <p v-if="numberError" class="mt-1.5 text-sm text-rose-700">{{ numberError }}</p>
          </div>

          <div>
            <label for="supplier_tax_id" class="mb-1.5 block text-sm font-semibold">Податковий номер</label>
            <input id="supplier_tax_id" v-model="supplierTaxId" required maxlength="10" inputmode="numeric" autocomplete="off" placeholder="40123456" class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 tabular-nums shadow-sm transition placeholder:text-stone-300 focus:border-brand focus:ring-2 focus:ring-brand/10" :aria-invalid="Boolean(supplierTaxIdError)">
            <p v-if="supplierTaxIdError" class="mt-1.5 text-sm text-rose-700">{{ supplierTaxIdError }}</p>
          </div>

          <div class="sm:col-span-2">
            <label for="supplier_name" class="mb-1.5 block text-sm font-semibold">Назва постачальника</label>
            <input id="supplier_name" v-model="supplierName" required maxlength="255" autocomplete="organization" placeholder="ТОВ Назва компанії" class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 shadow-sm transition placeholder:text-stone-300 focus:border-brand focus:ring-2 focus:ring-brand/10" :aria-invalid="Boolean(supplierNameError)">
            <p v-if="supplierNameError" class="mt-1.5 text-sm text-rose-700">{{ supplierNameError }}</p>
          </div>
        </div>

        <div class="border-y border-black/8 px-6 py-5 sm:px-8">
          <p class="text-[11px] font-bold uppercase tracking-[0.17em] text-accent-dark">02 · Фінанси</p>
          <h2 class="mt-1 text-xl font-semibold tracking-tight">Суми та дати</h2>
        </div>

        <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
          <div>
            <label for="net_amount" class="mb-1.5 block text-sm font-semibold">Сума без ПДВ</label>
            <input id="net_amount" v-model="netAmount" required type="number" inputmode="decimal" min="0.01" :max="MAX_INVOICE_AMOUNT" step="0.01" class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 tabular-nums shadow-sm transition focus:border-brand focus:ring-2 focus:ring-brand/10" :aria-invalid="Boolean(netError)">
            <p v-if="netError" class="mt-1.5 text-sm text-rose-700">{{ netError }}</p>
          </div>

          <div>
            <label for="vat_amount" class="mb-1.5 block text-sm font-semibold">Сума ПДВ</label>
            <input id="vat_amount" v-model="vatAmount" required type="number" inputmode="decimal" min="0" :max="MAX_INVOICE_AMOUNT" step="0.01" class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 tabular-nums shadow-sm transition focus:border-brand focus:ring-2 focus:ring-brand/10" :aria-invalid="Boolean(vatError)">
            <p v-if="vatError" class="mt-1.5 text-sm text-rose-700">{{ vatError }}</p>
          </div>

          <div>
            <label for="currency" class="mb-1.5 block text-sm font-semibold">Валюта</label>
            <select id="currency" v-model="currency" class="soft-select w-full" :aria-invalid="Boolean(currencyError)">
              <option v-for="option in currencyOptions" :key="option.code" :value="option.code">
                {{ option.code }} — {{ option.name }}
              </option>
            </select>
            <p v-if="currencyError" class="mt-1.5 text-sm text-rose-700">{{ currencyError }}</p>
          </div>

          <div />

          <div>
            <label for="issue_date" class="mb-1.5 block text-sm font-semibold">Дата виставлення</label>
            <InvoiceDatePicker id="issue_date" v-model="issueDate" :invalid="Boolean(issueDateError)" />
            <p v-if="issueDateError" class="mt-1.5 text-sm text-rose-700">{{ issueDateError }}</p>
          </div>

          <div>
            <label for="due_date" class="mb-1.5 block text-sm font-semibold">Сплатити до</label>
            <InvoiceDatePicker id="due_date" v-model="dueDate" :min="issueDate" :invalid="Boolean(dueDateError)" />
            <p v-if="dueDateError" class="mt-1.5 text-sm text-rose-700">{{ dueDateError }}</p>
          </div>
        </div>
      </div>

      <aside class="rounded-[24px] bg-brand p-6 text-white shadow-[0_22px_60px_rgb(24_60_43/0.16)] sm:p-8 lg:sticky lg:top-6">
        <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/50">Підсумок</p>
        <h2 class="mt-2 text-2xl font-semibold">Перевірте перед створенням</h2>

        <dl class="mt-8 space-y-4 text-sm">
          <div class="flex items-center justify-between gap-4">
            <dt class="text-white/60">Без ПДВ</dt>
            <dd class="font-semibold tabular-nums">{{ formatMoney(netAmount || 0, currencyCode) }}</dd>
          </div>
          <div class="flex items-center justify-between gap-4">
            <dt class="text-white/60">ПДВ</dt>
            <dd class="font-semibold tabular-nums">{{ formatMoney(vatAmount || 0, currencyCode) }}</dd>
          </div>
          <div class="flex items-end justify-between gap-4 border-t border-dashed border-white/20 pt-5">
            <dt class="font-semibold">Разом</dt>
            <dd class="text-2xl font-semibold tabular-nums text-[#ffb096]">{{ formatMoney(grossAmount, currencyCode) }}</dd>
          </div>
        </dl>

        <div class="mt-7 rounded-2xl bg-white/8 p-4 text-sm leading-6 text-white/70">
          Новий інвойс отримає статус <strong class="text-white">«На розгляді»</strong> і буде доступний для редагування.
        </div>

        <p v-if="submitError" class="mt-4 rounded-xl bg-rose-950/35 p-3 text-sm text-rose-100" role="alert">{{ submitError }}</p>

        <button type="submit" class="mt-6 w-full rounded-xl bg-accent px-4 py-3.5 text-sm font-bold text-white shadow-[0_8px_20px_rgb(233_111_71/0.25)] transition hover:-translate-y-0.5 hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-60" :disabled="isSubmitting || !meta.valid">
          {{ isSubmitting ? 'Створюємо…' : 'Створити інвойс' }}
        </button>
      </aside>
    </form>
  </section>
</template>
