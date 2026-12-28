export type Address = {
  id: number
  name: string
  phone: string
  postal_code: string
  prefecture: string
  city: string
  line1: string
  line2: string | null
}

export type OrderSummary = {
  number: string
  status: 'pending' | 'paid' | 'shipped' | 'cancelled'
  created_at: string
  /** Until then, an unpaid order keeps its crafts */
  expires_at: string
  total: number
  items: { product_id: number | null; name: string; unit_price: number; quantity: number; total: number }[]
}

export type Order = OrderSummary & {
  subtotal: number
  shipping_fee: number
  tax: number
  refunded_at: string | null
  address: Omit<Address, 'id'>
}
