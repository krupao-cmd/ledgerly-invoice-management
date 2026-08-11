export type InvoiceStatus = 'pending' | 'approved' | 'rejected'

export interface Invoice {
  id: number
  number: string
  supplier_name: string
  supplier_tax_id: string
  net_amount: string
  vat_amount: string
  gross_amount: string
  currency: string
  status: InvoiceStatus
  issue_date: string
  due_date: string
  created_at: string
  updated_at: string
}

export interface ApiResource<T> {
  data: T
}

export interface PaginatedInvoices {
  current_page: number
  data: Invoice[]
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
  status_counts: Record<InvoiceStatus, number>
  currencies: string[]
}
