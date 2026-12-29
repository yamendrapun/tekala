import type { Order, OrderSummary } from '../orders/types'
import type { Review } from '../reviews/types'

/** Null after the customer has deleted the account */
type Customer = { id: number; name: string; email: string } | null

export type AdminOrderSummary = OrderSummary & { customer: Customer }

export type AdminOrder = Order & {
  customer: Customer
  paid_at: string | null
  shipped_at: string | null
  cancelled_at: string | null
}

export type AdminReview = Pick<Review, 'id' | 'rating' | 'comment' | 'created_at'> & {
  customer: Customer
  product: { id: number; name: string }
}

type Sales = { orders: number; total: number }

export type Overview = {
  sales: { today: Sales; last_30_days: Sales }
  orders_to_ship: number
  low_stock: { id: number; slug: string; name_en: string; name_ja: string; stock: number }[]
}
