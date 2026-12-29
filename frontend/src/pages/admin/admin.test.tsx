import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test } from 'vitest'
import type { AdminOrder } from '../../admin/types'
import { logOut } from '../../lib/api'
import { fakeApi, loginAs, open } from '../../test-utils'

const customer = { id: 2, name: 'Hana Sato', email: 'hana@example.com' }
const order: AdminOrder = {
  number: 'TK-ABCD2345',
  status: 'paid',
  created_at: '2030-01-01T00:00:00Z',
  expires_at: '2030-01-01T00:30:00Z',
  paid_at: '2030-01-01T00:05:00Z',
  shipped_at: null,
  cancelled_at: null,
  refunded_at: null,
  items: [{ product_id: 2, name: 'Tea bowl', unit_price: 3200, quantity: 1, total: 3200 }],
  subtotal: 3200,
  shipping_fee: 600,
  total: 3800,
  tax: 345,
  address: {
    name: 'Hana Sato',
    phone: '0312345678',
    postal_code: '100-0001',
    prefecture: '東京都',
    city: '千代田区',
    line1: '千代田1-1',
    line2: null,
  },
  customer,
}
const page = (data: unknown[], meta = {}): [number, unknown] => [
  200,
  { data, meta: { current_page: 1, last_page: 1, total: data.length, ...meta } },
]
beforeEach(() => localStorage.setItem('tekala.has-login', '1'))

afterEach(async () => {
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

test('a customer finds no admin pages and asks for nothing', async () => {
  const requests = fakeApi(loginAs(false))
  open('/admin/orders')

  expect(await screen.findByRole('heading', { name: "We can't find this page" })).toBeTruthy()
  expect(screen.queryByRole('link', { name: 'Admin' })).toBeNull()
  expect(requests).toEqual(['POST /auth/refresh'])
})

test('the overview shows the sales and what needs attention', async () => {
  fakeApi({
    ...loginAs(true),
    'GET /admin/overview': () => [
      200,
      {
        data: {
          sales: { today: { orders: 1, total: 3800 }, last_30_days: { orders: 12, total: 96000 } },
          orders_to_ship: 5,
          low_stock: [
            { id: 1, slug: 'jug', name_en: 'Copper jug', name_ja: '銅の水差し', stock: 0 },
            { id: 2, slug: 'bowl', name_en: 'Tea bowl', name_ja: '抹茶碗', stock: 2 },
          ],
        },
      },
    ],
  })
  open('/admin')

  expect(await screen.findByText('¥96,000')).toBeTruthy()
  expect(screen.getByText('1 order')).toBeTruthy()
  expect(screen.getByText('Only 2 left')).toBeTruthy()
  expect(screen.getByRole('link', { name: 'See the orders' }).getAttribute('href')).toBe('/admin/orders?status=paid')
  expect(screen.getByRole('link', { name: 'Admin' })).toBeTruthy()
  expect(screen.queryByText(/demo account/)).toBeNull()
})

test('orders are searched within one status', async () => {
  fakeApi({
    ...loginAs(true),
    'GET /admin/orders': () => page([order, { ...order, number: 'TK-GONE2222', customer: null }]),
    'GET /admin/orders?status=paid': () => page([order], { last_page: 2 }),
    'GET /admin/orders?status=paid&search=hana%40example.com': () => page([order]),
  })
  const router = open('/admin/orders')
  expect(await screen.findByText(/Deleted account/)).toBeTruthy()

  await userEvent.click(screen.getByRole('link', { name: 'Paid' }))
  await waitFor(() => expect(screen.queryByText(/Deleted account/)).toBeNull())
  expect(screen.getByRole('link', { name: 'Page 2' }).getAttribute('href')).toBe('/admin/orders?status=paid&page=2')

  await userEvent.type(screen.getByRole('searchbox', { name: 'Number, name or email' }), ' hana@example.com {Enter}')
  expect(router.state.location.search).toBe('?status=paid&search=hana%40example.com')
  const link = await screen.findByRole('link', { name: 'Order TK-ABCD2345' })
  expect(link.getAttribute('href')).toBe('/admin/orders/TK-ABCD2345')
})

test('a paid order is marked as shipped after a second question', async () => {
  let current = order
  const requests = fakeApi({
    ...loginAs(true),
    'GET /admin/orders/TK-ABCD2345': () => [200, { data: current }],
    'POST /admin/orders/TK-ABCD2345/ship': () => {
      current = { ...order, status: 'shipped', shipped_at: '2030-01-02T00:00:00Z' }
      return [200, { data: current }]
    },
  })
  open('/admin/orders/TK-ABCD2345')

  await userEvent.click(await screen.findByRole('button', { name: 'Mark as shipped' }))
  expect(requests).not.toContain('POST /admin/orders/TK-ABCD2345/ship')
  await userEvent.click(screen.getByRole('button', { name: 'Yes, it is shipped' }))

  await waitFor(() => expect(screen.getByRole('status').textContent).toBe('Shipped'))
  expect(screen.queryByRole('button', { name: 'Cancel and pay back' })).toBeNull()
})

test('paying back names the amount, and a problem with Stripe is explained', async () => {
  fakeApi({
    ...loginAs(true),
    'GET /admin/orders/TK-ABCD2345': () => [200, { data: order }],
    'POST /admin/orders/TK-ABCD2345/cancel': () => [503, { message: 'Please try again in a moment.' }],
  })
  open('/admin/orders/TK-ABCD2345')

  await userEvent.click(await screen.findByRole('button', { name: 'Cancel and pay back' }))
  const question = screen.getByRole('group', { name: 'Cancel the order and pay back ¥3,800?' })
  await userEvent.click(within(question).getByRole('button', { name: 'Yes, pay it back' }))

  expect((await screen.findByRole('alert')).textContent).toBe('Please try again in a moment.')
  expect(screen.getByRole('button', { name: 'Cancel and pay back' })).toBeTruthy()
})

test('an unpaid order can only be cancelled', async () => {
  fakeApi({ ...loginAs(true), 'GET /admin/orders/TK-ABCD2345': () => [200, { data: { ...order, status: 'pending', paid_at: null } }] })
  open('/admin/orders/TK-ABCD2345')

  expect(await screen.findByRole('button', { name: 'Cancel the order' })).toBeTruthy()
  expect(screen.queryByRole('button', { name: 'Mark as shipped' })).toBeNull()
})

test('the admin removes a review', async () => {
  const review = { id: 9, rating: 1, comment: 'Rude words.', created_at: '2030-01-01T00:00:00Z', customer, product: { id: 2, name: 'Tea bowl' } }
  let reviews = [review]
  fakeApi({
    ...loginAs(true),
    'GET /admin/reviews': () => page([]),
    'GET /admin/reviews?rating=1': () => page(reviews),
    'DELETE /admin/reviews/9': () => {
      reviews = []
      return [204]
    },
  })
  open('/admin/reviews')

  await userEvent.click(await screen.findByRole('link', { name: '1 star' }))
  expect(await screen.findByText('Rude words.')).toBeTruthy()
  await userEvent.click(screen.getByRole('button', { name: 'Remove: Tea bowl, Hana Sato' }))
  await userEvent.click(screen.getByRole('button', { name: 'Yes, remove it' }))

  expect(await screen.findByText('No reviews yet.')).toBeTruthy()
})

test('the demo admin reads that nothing is saved', async () => {
  fakeApi({ ...loginAs(true, true), 'GET /admin/orders': () => page([order]) })
  open('/admin/orders')

  expect(await screen.findByText(/You can look at everything, but nothing is saved/)).toBeTruthy()
})
