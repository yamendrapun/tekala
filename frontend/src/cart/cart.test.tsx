import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import { logOut } from '../lib/api'
import { leaveTo } from '../orders/payment'
import type { Product } from '../products/types'
import { fakeApi, open } from '../test-utils'
import { addToCart, clearCart, setQuantity } from './cart'

vi.mock(import('../orders/payment'), async (original) => ({ ...(await original()), leaveTo: vi.fn() }))

const bowl: Product = {
  id: 2,
  slug: 'tea-bowl',
  name: 'Tea bowl',
  origin: 'japan',
  price: 3200,
  stock: 2,
  rating: null,
  reviews_count: 0,
  category: { slug: 'tableware', name: 'Tableware' },
  image: null,
}
const address = {
  id: 7,
  name: 'Hana Sato',
  phone: '0312345678',
  postal_code: '100-0001',
  prefecture: '東京都',
  city: '千代田区',
  line1: '千代田1-1',
  line2: null,
}
const order = {
  number: 'TK-ABCD2345',
  status: 'pending',
  created_at: '2030-01-01T00:00:00Z',
  expires_at: '2030-01-01T00:30:00Z',
  items: [{ product_id: 2, name: 'Tea bowl', unit_price: 3200, quantity: 1, total: 3200 }],
  subtotal: 3200,
  shipping_fee: 600,
  total: 3800,
  tax: 345,
  address,
}

type Item = { product_id: number; quantity: number }

/** Prices a cart in the same way as the API */
function quote({ body }: { body: unknown }): [number, unknown] {
  const items = (body as { items: Item[] }).items.map((item) => ({
    ...item,
    total: item.quantity * bowl.price,
    product: bowl,
    problem: item.quantity > bowl.stock ? 'not_enough_stock' : null,
  }))
  const subtotal = items.reduce((sum, item) => sum + item.total, 0)
  const can_order = items.every((item) => item.problem === null)

  return [200, { data: { items, subtotal, shipping_fee: 600, total: subtotal + 600, tax: 345, free_shipping_from: 10_000, can_order } }]
}

const login = {
  'POST /auth/refresh': () =>
    [200, { data: { user: { id: 1, name: 'Hana', email: 'hana@example.com', locale: 'en', is_admin: false }, access_token: 'a' } }] as [number, unknown],
}

beforeEach(() => vi.mocked(leaveTo).mockClear())

afterEach(async () => {
  clearCart()
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

test('a craft goes into the cart until none are left', async () => {
  fakeApi({ 'GET /products/tea-bowl': () => [200, { data: { ...bowl, description: 'A bowl.', images: [] } }] })
  open('/products/tea-bowl')

  const button = await screen.findByRole('button', { name: 'Add to cart' })
  await userEvent.click(button)
  expect(screen.getByText(/Added to your cart/)).toBeTruthy()

  await userEvent.click(button)
  await userEvent.click(button)
  expect(screen.getByText(/All we have are in your cart/)).toBeTruthy()
  expect(screen.getByRole('link', { name: 'Cart (2)' })).toBeTruthy()
  // Only ids and quantities, never a price
  expect(localStorage.getItem('tekala.cart')).toBe('[{"product_id":2,"quantity":2}]')
})

test('the cart shows the prices of the API and can be changed', async () => {
  addToCart(2)
  fakeApi({ 'POST /cart/quote': quote })
  open('/cart')

  const total = await screen.findByRole('region', { name: 'Total' })
  expect(within(total).getByText('¥3,800')).toBeTruthy()
  expect(within(total).getByText('¥6,800 more for free shipping')).toBeTruthy()

  await userEvent.click(screen.getByRole('button', { name: 'One more: Tea bowl' }))
  expect(await within(total).findByText('¥7,000')).toBeTruthy()

  await userEvent.click(screen.getByRole('button', { name: 'Remove Tea bowl' }))
  expect(await screen.findByText('Your cart is empty.')).toBeTruthy()
})

test('a cart with too many can not be ordered until it is corrected', async () => {
  addToCart(2)
  setQuantity(2, 5)
  fakeApi({ 'POST /cart/quote': quote })
  open('/cart')

  expect(await screen.findByText('Only 2 left')).toBeTruthy()
  expect(screen.queryByRole('link', { name: 'Go to checkout' })).toBeNull()

  await userEvent.click(screen.getByRole('button', { name: 'One less: Tea bowl' }))

  await waitFor(() => expect(screen.queryByText('Only 2 left')).toBeNull())
  expect(screen.getByRole('link', { name: 'Go to checkout' })).toBeTruthy()
  expect(screen.getByRole('link', { name: 'Cart (2)' })).toBeTruthy()
})

test('a visitor has to log in before the checkout', async () => {
  addToCart(2)
  fakeApi({ 'POST /cart/quote': quote })
  const router = open('/checkout')

  expect(await screen.findByRole('heading', { name: 'Log in' })).toBeTruthy()
  expect(router.state.location.state).toEqual({ from: '/checkout' })
})

test('a customer saves an address, orders and goes to the payment page', async () => {
  localStorage.setItem('tekala.has-login', '1')
  addToCart(2)
  let addresses: unknown[] = []
  fakeApi({
    ...login,
    'POST /cart/quote': quote,
    'GET /addresses': () => [200, { data: addresses }],
    'POST /addresses': ({ body }) => {
      expect(body).toMatchObject({ name: 'Hana Sato', prefecture: '東京都' })
      addresses = [address]
      return [201, { data: address }]
    },
    'POST /orders': ({ body }) => {
      expect(body).toEqual({ items: [{ product_id: 2, quantity: 1 }], address_id: 7, total: 3800 })
      return [201, { data: order }]
    },
    'POST /orders/TK-ABCD2345/payment': () => [200, { data: { url: 'https://checkout.stripe.com/pay' } }],
    'GET /orders/TK-ABCD2345': () => [200, { data: order }],
  })
  const router = open('/checkout')

  await userEvent.type(await screen.findByLabelText('Name'), 'Hana Sato')
  await userEvent.selectOptions(screen.getByLabelText('Prefecture'), 'Tokyo')
  await userEvent.click(screen.getByRole('button', { name: 'Save the address' }))
  expect(await screen.findByRole('radio', { name: /Hana Sato/, checked: true })).toBeTruthy()

  await userEvent.click(screen.getByRole('button', { name: 'Order and pay' }))

  await waitFor(() => expect(leaveTo).toHaveBeenCalledWith('https://checkout.stripe.com/pay'))
  expect(router.state.location.pathname).toBe('/orders/TK-ABCD2345')
  expect(screen.getByRole('link', { name: 'Cart' })).toBeTruthy()
})

test('a changed price stops the order and shows the new one', async () => {
  localStorage.setItem('tekala.has-login', '1')
  addToCart(2)
  const requests = fakeApi({
    ...login,
    'POST /cart/quote': quote,
    'GET /addresses': () => [200, { data: [address] }],
    'POST /orders': () => [409, { message: 'A price has changed. Please check your cart again.' }],
  })
  open('/checkout')

  await userEvent.click(await screen.findByRole('button', { name: 'Order and pay' }))

  expect((await screen.findByRole('alert')).textContent).toBe('A price has changed. Please check your cart again.')
  await waitFor(() => expect(requests.filter((name) => name === 'POST /cart/quote')).toHaveLength(2))
  expect(screen.getByRole('link', { name: 'Cart (1)' })).toBeTruthy()
  expect(leaveTo).not.toHaveBeenCalled()
})

test('an order stays when the payment page does not open, and can be paid later', async () => {
  localStorage.setItem('tekala.has-login', '1')
  addToCart(2)
  let isDown = true
  fakeApi({
    ...login,
    'POST /cart/quote': quote,
    'GET /addresses': () => [200, { data: [address] }],
    'POST /orders': () => [201, { data: order }],
    'GET /orders/TK-ABCD2345': () => [200, { data: order }],
    'POST /orders/TK-ABCD2345/payment': () =>
      isDown ? [503, { message: 'Please try again in a moment.' }] : [200, { data: { url: 'https://checkout.stripe.com/pay' } }],
  })
  open('/checkout')
  await userEvent.click(await screen.findByRole('button', { name: 'Order and pay' }))

  const pay = await screen.findByRole('button', { name: 'Pay now' })
  await userEvent.click(pay)
  expect((await screen.findByRole('alert')).textContent).toBe('Please try again in a moment.')

  isDown = false
  await userEvent.click(pay)
  await waitFor(() => expect(leaveTo).toHaveBeenCalledOnce())
})

test('the thank-you page waits until the API says that the order is paid', async () => {
  localStorage.setItem('tekala.has-login', '1')
  let status = 'pending'
  fakeApi({ ...login, 'GET /orders/TK-ABCD2345': () => [200, { data: { ...order, status } }] })
  open('/orders/TK-ABCD2345?payment=done')

  expect(await screen.findByRole('heading', { name: 'Checking your payment' })).toBeTruthy()
  expect(screen.queryByText('Thank you for your order!')).toBeNull()

  status = 'paid'
  expect(await screen.findByRole('heading', { name: 'Thank you for your order!' }, { timeout: 4000 })).toBeTruthy()
})
