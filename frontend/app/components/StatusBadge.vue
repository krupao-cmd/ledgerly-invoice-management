<script setup lang="ts">
import type { InvoiceStatus } from '~/types/invoice'

const props = defineProps<{ status: InvoiceStatus }>()

const labels: Record<InvoiceStatus, string> = {
  pending: 'На розгляді',
  approved: 'Погоджено',
  rejected: 'Відхилено',
}

const styles: Record<InvoiceStatus, string> = {
  pending: 'bg-amber-100/70 text-amber-900 ring-amber-700/15',
  approved: 'bg-emerald-100/70 text-emerald-900 ring-emerald-700/15',
  rejected: 'bg-rose-100/70 text-rose-900 ring-rose-700/15',
}
</script>

<template>
  <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold ring-1 ring-inset" :class="styles[props.status]">
    <span class="mr-1.5 size-1.5 rounded-full bg-current opacity-70" />
    {{ labels[props.status] }}
  </span>
</template>
