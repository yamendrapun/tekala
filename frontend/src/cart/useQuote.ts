import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { api } from '../lib/api'
import type { Product } from '../products/types'
import { useLocale } from '../text/locale'
import { useCart } from './cart'

export type QuoteItem = {
  product_id: number
  quantity: number
  total: number
  problem: 'not_enough_stock' | 'sold_out' | 'unavailable' | null
  product: Product | null
}

export type Quote = {
  items: QuoteItem[]
  subtotal: number
  shipping_fee: number
  total: number
  tax: number
  free_shipping_from: number
  can_order: boolean
}

/** What the cart costs now. Only the API calculates prices. */
export function useQuote() {
  const items = useCart()
  const locale = useLocale()

  return useQuery({
    queryKey: ['cart-quote', items, locale],
    queryFn: ({ signal }) => api<{ data: Quote }>('/cart/quote', { method: 'POST', body: { items }, signal }),
    enabled: items.length > 0,
    placeholderData: keepPreviousData,
    // Prices and stock can change at any time
    staleTime: 0,
  })
}
