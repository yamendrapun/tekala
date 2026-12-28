import { useSyncExternalStore } from 'react'

export type CartItem = { product_id: number; quantity: number }

// The API accepts no more than this
const MOST_CRAFTS = 50
export const MOST_OF_ONE = 99

const SAVED = 'tekala.cart'
const listeners = new Set<() => void>()
let items = read()

// Another tab changed the cart
window.addEventListener('storage', (event) => {
  if (event.key === SAVED || event.key === null) {
    items = read()
    listeners.forEach((listener) => listener())
  }
})

/** Only ids and quantities are saved. Names, prices and stock always come from the API. */
function read(): CartItem[] {
  try {
    const saved: unknown = JSON.parse(localStorage.getItem(SAVED) ?? '[]')
    return Array.isArray(saved) ? saved.filter(isCartItem).slice(0, MOST_CRAFTS) : []
  } catch {
    return []
  }
}

function isCartItem(item: Partial<CartItem> | null): item is CartItem {
  return (
    Number.isInteger(item?.product_id) &&
    Number.isInteger(item?.quantity) &&
    item!.quantity! >= 1 &&
    item!.quantity! <= MOST_OF_ONE
  )
}

function save(next: CartItem[]) {
  items = next
  localStorage.setItem(SAVED, JSON.stringify(next))
  listeners.forEach((listener) => listener())
}

export function addToCart(productId: number) {
  const item = items.find((item) => item.product_id === productId)

  if (item) setQuantity(productId, item.quantity + 1)
  else save([...items, { product_id: productId, quantity: 1 }].slice(-MOST_CRAFTS))
}

export function setQuantity(productId: number, quantity: number) {
  const allowed = Math.min(Math.max(quantity, 1), MOST_OF_ONE)
  save(items.map((item) => (item.product_id === productId ? { ...item, quantity: allowed } : item)))
}

export function removeFromCart(productId: number) {
  save(items.filter((item) => item.product_id !== productId))
}

export function clearCart() {
  save([])
}

function subscribe(listener: () => void) {
  listeners.add(listener)
  return () => listeners.delete(listener)
}

export function useCart(): CartItem[] {
  return useSyncExternalStore(subscribe, () => items)
}
