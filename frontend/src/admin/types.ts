import type { Idea } from '../ideas/types'
import type { Order, OrderSummary } from '../orders/types'
import type { Origin, Picture } from '../products/types'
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
  low_stock: AdminCraft[]
}

export type AdminCategory = {
  id: number
  slug: string
  name_en: string
  name_ja: string
  position: number
  products_count?: number
}

/** What a craft and an idea have in common */
export type CraftTexts = {
  name_en: string
  name_ja: string
  description_en: string
  description_ja: string
  origin: Origin
}

export type AdminPicture = Omit<Picture, 'alt'> & { id: number; alt_en: string; alt_ja: string; position: number }

export type AdminCraft = CraftTexts & {
  id: number
  slug: string
  price: number
  stock: number
  is_published: boolean
  category: AdminCategory
  images: AdminPicture[]
}

export type StockMovement = {
  change: number
  reason: 'order' | 'cancelled' | 'restock' | 'correction'
  order_number: string | null
  changed_by: string | null
  created_at: string
}

export type AdminIdea = CraftTexts & {
  id: number
  product_id: number | null
  image: Omit<Picture, 'alt'> | null
  status: Idea['status']
  votes_count: number
}
