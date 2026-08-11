<script setup lang="ts">
const props = withDefaults(defineProps<{
  id: string
  modelValue: string
  min?: string
  disabled?: boolean
  invalid?: boolean
}>(), {
  min: '',
  disabled: false,
  invalid: false,
})

const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

const weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Нд']
const monthFormatter = new Intl.DateTimeFormat('uk-UA', { month: 'long', year: 'numeric' })
const valueFormatter = new Intl.DateTimeFormat('uk-UA', { day: '2-digit', month: 'long', year: 'numeric' })

function parseDate(value: string): Date | null {
  const [year, month, day] = value.split('-').map(Number)
  return year && month && day ? new Date(year, month - 1, day, 12) : null
}

function toIso(date: Date): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

const initialDate = parseDate(props.modelValue) ?? parseDate(props.min) ?? new Date()
const visibleMonth = ref(new Date(initialDate.getFullYear(), initialDate.getMonth(), 1, 12))
const open = ref(false)
const root = ref<HTMLElement | null>(null)
const today = toIso(new Date())

function closeOutside(event: MouseEvent): void {
  if (open.value && !root.value?.contains(event.target as Node)) open.value = false
}

onMounted(() => document.addEventListener('click', closeOutside))
onUnmounted(() => document.removeEventListener('click', closeOutside))

watch(() => props.modelValue, (value) => {
  const date = parseDate(value)
  if (date) visibleMonth.value = new Date(date.getFullYear(), date.getMonth(), 1, 12)
})

const monthLabel = computed(() => monthFormatter.format(visibleMonth.value))
const formattedValue = computed(() => {
  const date = parseDate(props.modelValue)
  return date ? valueFormatter.format(date) : 'Оберіть дату'
})
const days = computed(() => {
  const year = visibleMonth.value.getFullYear()
  const month = visibleMonth.value.getMonth()
  const firstWeekday = (new Date(year, month, 1, 12).getDay() + 6) % 7

  return Array.from({ length: 42 }, (_, index) => {
    const date = new Date(year, month, index - firstWeekday + 1, 12)
    const iso = toIso(date)

    return {
      iso,
      number: date.getDate(),
      outside: date.getMonth() !== month,
      disabled: Boolean(props.min && iso < props.min),
    }
  })
})

function moveMonth(offset: number): void {
  visibleMonth.value = new Date(visibleMonth.value.getFullYear(), visibleMonth.value.getMonth() + offset, 1, 12)
}

function selectDate(iso: string, disabled: boolean): void {
  if (disabled) return
  emit('update:modelValue', iso)
  open.value = false
}
</script>

<template>
  <div ref="root" class="w-full" @keydown.esc="open = false">
    <button
      :id="id"
      type="button"
      class="flex min-h-12 w-full items-center justify-between gap-3 rounded-xl border border-black/15 bg-white px-3.5 py-3 text-left shadow-sm transition hover:border-brand/30 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/10 disabled:cursor-not-allowed disabled:bg-black/[0.035] disabled:text-stone-400"
      :class="invalid ? 'border-rose-600 bg-rose-50 ring-4 ring-rose-600/10' : ''"
      :disabled="disabled"
      :aria-expanded="open"
      :aria-controls="`${id}-calendar`"
      :aria-invalid="invalid"
      @click="open = !open"
    >
      <span :class="modelValue ? 'font-medium text-ink' : 'text-stone-400'">{{ formattedValue }}</span>
      <svg class="size-5 shrink-0 text-brand" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M7 3v3m10-3v3M4.5 9h15M6 5h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
      </svg>
    </button>

    <div
      v-if="open"
      :id="`${id}-calendar`"
      class="mt-2 w-full max-w-full overflow-hidden rounded-2xl border border-black/10 bg-white p-3 shadow-[0_14px_35px_rgb(32_42_36/0.12)]"
      role="dialog"
      :aria-label="`Календар: ${monthLabel}`"
    >
      <div class="mb-3 flex items-center justify-between gap-2">
        <button type="button" class="grid size-9 place-items-center rounded-xl text-lg text-brand transition hover:bg-brand/8" aria-label="Попередній місяць" @click="moveMonth(-1)">←</button>
        <strong class="capitalize text-sm font-semibold text-ink">{{ monthLabel }}</strong>
        <button type="button" class="grid size-9 place-items-center rounded-xl text-lg text-brand transition hover:bg-brand/8" aria-label="Наступний місяць" @click="moveMonth(1)">→</button>
      </div>

      <div class="grid grid-cols-7 text-center text-[10px] font-bold uppercase tracking-wide text-stone-400">
        <span v-for="weekday in weekdays" :key="weekday" class="py-1">{{ weekday }}</span>
      </div>
      <div class="mt-1 grid grid-cols-7 gap-1">
        <button
          v-for="day in days"
          :key="day.iso"
          type="button"
          class="aspect-square min-w-0 rounded-xl text-xs font-semibold tabular-nums transition"
          :class="[
            day.iso === modelValue ? 'bg-brand text-white shadow-sm' : '',
            day.iso !== modelValue && day.iso === today ? 'ring-1 ring-brand/35 text-brand' : '',
            day.iso !== modelValue && !day.disabled ? 'hover:bg-brand/8' : '',
            day.outside ? 'text-stone-300' : 'text-ink',
            day.disabled ? 'cursor-not-allowed text-stone-200 line-through' : '',
          ]"
          :disabled="day.disabled"
          :aria-label="day.iso"
          :aria-pressed="day.iso === modelValue"
          @click="selectDate(day.iso, day.disabled)"
        >
          {{ day.number }}
        </button>
      </div>
    </div>
  </div>
</template>
