import { api } from '../lib/api'

/** The address of the payment page at Stripe. Asking again gives the same page. */
export async function paymentPage(orderNumber: string): Promise<string> {
  const { data } = await api<{ data: { url: string } }>(`/orders/${orderNumber}/payment`, { method: 'POST' })
  return data.url
}

/** Leaves the shop. In its own function, because tests can't do that. */
export function leaveTo(url: string) {
  window.location.assign(url)
}
