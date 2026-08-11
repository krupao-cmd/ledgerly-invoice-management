<script setup lang="ts">
import { toTypedSchema } from '@vee-validate/zod'
import { useField, useForm } from 'vee-validate'
import { z } from 'zod'
import type { ApiResource, Invoice } from '~/types/invoice'
import { formatMoney } from '~/utils/format'

const props = defineProps<{ invoice: Invoice }>()
const emit = defineEmits<{ saved: [invoice: Invoice] }>()

const MAX_INVOICE_AMOUNT = 999_999_999.99
const amountLimitMessage = 'Сума не може перевищувати 999 999 999,99'

const schema = toTypedSchema(z.object({
  net_amount: z.preprocess(
    value => value === '' || value == null ? undefined : value,
    z.coerce.number({ message: 'Вкажіть суму без ПДВ' }).positive('Сума має бути більшою за нуль').max(MAX_INVOICE_AMOUNT, amountLimitMessage),
  ),
  vat_amount: z.preprocess(
    value => value === '' || value == null ? undefined : value,
    z.coerce.number({ message: 'Вкажіть суму ПДВ' }).min(0, 'ПДВ не може бути від’ємним').max(MAX_INVOICE_AMOUNT, amountLimitMessage),
  ),
  due_date: z.string().min(1, 'Оберіть строк оплати').refine(
    value => value >= props.invoice.issue_date.slice(0, 10),
    'Строк оплати не може бути раніше дати виставлення',
  ),
}).superRefine((values, context) => {
  if (values.net_amount + values.vat_amount > MAX_INVOICE_AMOUNT) {
    context.addIssue({
      code: 'custom',
      path: ['vat_amount'],
      message: 'Загальна сума не може перевищувати 999 999 999,99',
    })
  }
}))

const { handleSubmit, isSubmitting, meta, setErrors, resetForm } = useForm({
  validationSchema: schema,
  initialValues: {
    net_amount: Number(props.invoice.net_amount),
    vat_amount: Number(props.invoice.vat_amount),
    due_date: props.invoice.due_date.slice(0, 10),
  },
})
const { value: netAmount, errorMessage: netError } = useField<number>('net_amount')
const { value: vatAmount, errorMessage: vatError } = useField<number>('vat_amount')
const { value: dueDate, errorMessage: dueError } = useField<string>('due_date')

const grossAmount = computed(() => Math.round((Number(netAmount.value || 0) + Number(vatAmount.value || 0)) * 100) / 100)
const canEdit = computed(() => props.invoice.status === 'pending')
const submitError = ref('')
const saved = ref(false)

const submit = handleSubmit(async (values) => {
  submitError.value = ''
  saved.value = false

  try {
    const response = await $fetch<ApiResource<Invoice>>(`${useApiBase()}/invoices/${props.invoice.id}`, {
      method: 'PUT',
      headers: { Accept: 'application/json' },
      body: {
        net_amount: values.net_amount.toFixed(2),
        vat_amount: values.vat_amount.toFixed(2),
        gross_amount: (values.net_amount + values.vat_amount).toFixed(2),
        due_date: values.due_date,
      },
    })

    emit('saved', response.data)
    resetForm({
      values: {
        net_amount: Number(response.data.net_amount),
        vat_amount: Number(response.data.vat_amount),
        due_date: response.data.due_date.slice(0, 10),
      },
    })
    saved.value = true
  } catch (error: unknown) {
    const failure = error as {
      data?: { message?: string, errors?: Record<string, string[]> }
    }
    const errors = failure.data?.errors

    if (errors) {
      setErrors({
        net_amount: errors.net_amount?.[0],
        vat_amount: errors.vat_amount?.[0],
        due_date: errors.due_date?.[0],
      })
    }

    submitError.value = errors ? '' : 'Не вдалося зберегти зміни. Можливо, статус інвойсу вже змінився.'
  }
})
</script>

<template>
  <aside class="rounded-[24px] border border-black/8 bg-cream p-6 shadow-[0_16px_45px_rgb(32_42_36/0.05)] sm:p-8">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="text-[11px] font-bold uppercase tracking-[0.17em] text-accent-dark">Швидке редагування</p>
        <h2 class="mt-1 text-xl font-semibold tracking-tight">Уточнити дані</h2>
        <p class="mt-2 text-sm leading-6 text-stone-500">Суми зберігаються з точністю до копійок.</p>
      </div>
      <span v-if="!canEdit" class="rounded-full bg-black/5 px-3 py-1.5 text-xs font-semibold text-stone-500">Закрито</span>
    </div>

    <div v-if="!canEdit" class="mt-5 rounded-2xl border border-black/8 bg-black/[0.025] p-4 text-sm leading-6 text-stone-600">
      Погоджений або відхилений інвойс уже зафіксовано. Редагувати можна лише документи на розгляді.
    </div>

    <form novalidate class="mt-6" @submit="submit">
      <fieldset class="space-y-5" :disabled="!canEdit || isSubmitting">
        <div>
          <label for="net_amount" class="mb-1.5 block text-sm font-semibold">Сума без ПДВ</label>
          <input
            id="net_amount"
            v-model="netAmount"
            required
            type="number"
            inputmode="decimal"
            min="0.01"
            :max="MAX_INVOICE_AMOUNT"
            step="0.01"
            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 tabular-nums shadow-sm transition focus:border-brand focus:ring-2 focus:ring-brand/10 disabled:bg-black/[0.035] disabled:text-stone-400"
            :aria-invalid="Boolean(netError)"
          >
          <p v-if="netError" class="mt-1.5 text-sm text-rose-700">{{ netError }}</p>
        </div>

        <div>
          <label for="vat_amount" class="mb-1.5 block text-sm font-semibold">Сума ПДВ</label>
          <input
            id="vat_amount"
            v-model="vatAmount"
            required
            type="number"
            inputmode="decimal"
            min="0"
            :max="MAX_INVOICE_AMOUNT"
            step="0.01"
            class="w-full rounded-xl border border-black/15 bg-white px-3.5 py-3 tabular-nums shadow-sm transition focus:border-brand focus:ring-2 focus:ring-brand/10 disabled:bg-black/[0.035] disabled:text-stone-400"
            :aria-invalid="Boolean(vatError)"
          >
          <p v-if="vatError" class="mt-1.5 text-sm text-rose-700">{{ vatError }}</p>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-2xl bg-brand px-4 py-3.5 text-white">
          <span class="text-sm text-white/65">Разом до сплати</span>
          <strong class="text-lg tabular-nums text-white">{{ formatMoney(grossAmount, invoice.currency) }}</strong>
        </div>

        <div>
          <label for="due_date" class="mb-1.5 block text-sm font-semibold">Сплатити до</label>
          <InvoiceDatePicker id="due_date" v-model="dueDate" :min="invoice.issue_date.slice(0, 10)" :invalid="Boolean(dueError)" />
          <p v-if="dueError" class="mt-1.5 text-sm text-rose-700">{{ dueError }}</p>
        </div>
      </fieldset>

      <p v-if="submitError" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800" role="alert">{{ submitError }}</p>
      <p v-if="saved" class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-800" role="status">Зміни збережено.</p>

      <button
        type="submit"
        class="mt-5 w-full rounded-xl bg-accent px-4 py-3.5 text-sm font-bold text-white shadow-[0_8px_20px_rgb(233_111_71/0.22)] transition hover:-translate-y-0.5 hover:bg-accent-dark disabled:cursor-not-allowed disabled:bg-stone-300 disabled:shadow-none"
        :disabled="!canEdit || isSubmitting || !meta.valid"
      >
        {{ isSubmitting ? 'Зберігаємо…' : 'Зберегти зміни' }}
      </button>
    </form>
  </aside>
</template>
