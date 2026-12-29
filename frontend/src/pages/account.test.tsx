import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test } from 'vitest'
import { logOut } from '../lib/api'
import { fakeApi, open } from '../test-utils'

const user = { id: 1, name: 'Hana', email: 'hana@example.com', locale: 'en', is_admin: false }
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
  refunded_at: null,
  items: [{ product_id: 2, name: 'Tea bowl', unit_price: 3200, quantity: 1, total: 3200 }],
  subtotal: 3200,
  shipping_fee: 600,
  total: 3800,
  tax: 345,
  address,
}

const login = {
  'POST /auth/refresh': () => [200, { data: { user, access_token: 'a' } }] as [number, unknown],
  'GET /me': () => [200, { data: user }] as [number, unknown],
}

beforeEach(() => localStorage.setItem('tekala.has-login', '1'))

afterEach(async () => {
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
  localStorage.removeItem('tekala.has-login')
})

test('the list of orders has pages and leads to an order', async () => {
  const page = (current_page: number, number: string): [number, unknown] => [
    200,
    { data: [{ ...order, number }], meta: { current_page, last_page: 2, per_page: 20, total: 21 } },
  ]
  fakeApi({
    ...login,
    'GET /orders': () => page(1, 'TK-ABCD2345'),
    'GET /orders?page=2': () => page(2, 'TK-SECOND22'),
  })
  const router = open('/orders')

  const link = await screen.findByRole('link', { name: 'Order TK-ABCD2345' })
  expect(link.getAttribute('href')).toBe('/orders/TK-ABCD2345')
  expect(screen.getByText('Waiting for payment')).toBeTruthy()
  expect(screen.getByText('1 × Tea bowl')).toBeTruthy()

  await router.navigate('/orders?page=2')
  expect(await screen.findByRole('link', { name: 'Order TK-SECOND22' })).toBeTruthy()
})

test('an order is cancelled only after a second question', async () => {
  let status = 'pending'
  const requests = fakeApi({
    ...login,
    'GET /orders/TK-ABCD2345': () => [200, { data: { ...order, status } }],
    'POST /orders/TK-ABCD2345/cancel': () => {
      status = 'cancelled'
      return [200, { data: { ...order, status } }]
    },
  })
  open('/orders/TK-ABCD2345')

  await userEvent.click(await screen.findByRole('button', { name: 'Cancel the order' }))
  expect(document.activeElement?.textContent).toBe('No')
  await userEvent.click(screen.getByRole('button', { name: 'No' }))
  expect(requests).not.toContain('POST /orders/TK-ABCD2345/cancel')

  await userEvent.click(screen.getByRole('button', { name: 'Cancel the order' }))
  await userEvent.click(screen.getByRole('button', { name: 'Yes, cancel it' }))

  await waitFor(() => expect(screen.queryByRole('button', { name: 'Pay now' })).toBeNull())
  expect(requests).toContain('POST /orders/TK-ABCD2345/cancel')
})

test('an address can be changed and removed', async () => {
  let addresses = [address]
  fakeApi({
    ...login,
    'GET /addresses': () => [200, { data: addresses }],
    'PATCH /addresses/7': ({ body }) => {
      addresses = [{ ...address, ...(body as object) }]
      return [200, { data: addresses[0] }]
    },
    'DELETE /addresses/7': () => {
      addresses = []
      return [204]
    },
  })
  open('/addresses')

  await userEvent.click(await screen.findByRole('button', { name: /^Change: Hana Sato/ }))
  const name = screen.getByLabelText<HTMLInputElement>('Name')
  expect(name.value).toBe('Hana Sato')
  await userEvent.clear(name)
  await userEvent.type(name, 'Hana Suzuki')
  await userEvent.click(screen.getByRole('button', { name: 'Save the address' }))

  await userEvent.click(await screen.findByRole('button', { name: /^Remove: Hana Suzuki/ }))
  await userEvent.click(screen.getByRole('button', { name: 'Yes, remove it' }))
  expect(await screen.findByText('You have no saved address yet.')).toBeTruthy()
})

test('a new password needs the current one and is not kept in the form', async () => {
  let tries = 0
  fakeApi({
    ...login,
    'PATCH /me': ({ body }) => {
      expect(Object.keys(body as object).sort()).toEqual(['current_password', 'password'])
      return ++tries === 1
        ? [422, { message: 'Wrong', errors: { current_password: ['The password is wrong.'] } }]
        : [200, { data: user }]
    },
  })
  open('/account')

  const fold = (await screen.findByText('Change the password', { selector: 'summary' })).closest('details')!
  fold.open = true
  const form = within(fold)
  await userEvent.type(form.getByLabelText('Current password'), 'not-this-one')
  await userEvent.type(form.getByLabelText(/^New password/), 'a-new-password')
  await userEvent.click(form.getByRole('button', { name: 'Change the password' }))
  expect(await form.findByText('The password is wrong.')).toBeTruthy()

  await userEvent.click(form.getByRole('button', { name: 'Change the password' }))
  expect(await form.findByText('Saved.')).toBeTruthy()
  expect(form.getByLabelText<HTMLInputElement>('Current password').value).toBe('')
})

test('a new email address is saved with the current password', async () => {
  let email = 'hana@example.com'
  fakeApi({
    ...login,
    'GET /me': () => [200, { data: { ...user, email } }],
    'PATCH /me': ({ body }) => {
      expect(body).toEqual({ email: 'new@example.com', current_password: 'password' })
      email = 'new@example.com'
      return [200, { data: { ...user, email } }]
    },
  })
  open('/account')

  const fold = (await screen.findByText('Change the email', { selector: 'summary' })).closest('details')!
  fold.open = true
  await userEvent.type(within(fold).getByLabelText('New email'), 'new@example.com')
  await userEvent.type(within(fold).getByLabelText('Current password'), 'password')
  await userEvent.click(within(fold).getByRole('button', { name: 'Change the email' }))

  expect(await within(fold).findByText('Now: new@example.com')).toBeTruthy()
  expect(within(fold).getByText('Saved.')).toBeTruthy()
})

test('deleting the account ends the login and says goodbye', async () => {
  fakeApi({ ...login, 'DELETE /me': () => [204] })
  const router = open('/account')

  const fold = (await screen.findByText('Delete the account', { selector: 'summary' })).closest('details')!
  fold.open = true
  await userEvent.type(within(fold).getByLabelText('Current password'), 'password')
  await userEvent.click(within(fold).getByRole('button', { name: 'Delete it forever' }))

  expect(await screen.findByRole('heading', { name: 'Your account was deleted' })).toBeTruthy()
  expect(router.state.location.pathname).toBe('/goodbye')
  expect(await screen.findByRole('link', { name: 'Log in' })).toBeTruthy()
  expect(localStorage.getItem('tekala.has-login')).toBeNull()
})

test('asking for a new password never says if there is an account', async () => {
  localStorage.removeItem('tekala.has-login')
  fakeApi({ 'POST /auth/forgot-password': () => [204] })
  open('/forgot-password')

  await userEvent.type(screen.getByLabelText('Email'), 'nobody@example.com')
  await userEvent.click(screen.getByRole('button', { name: 'Send the link' }))

  expect(await screen.findByText(/If there is an account with this email/)).toBeTruthy()
})

test('the link of the email sets a new password and leads to the login', async () => {
  localStorage.removeItem('tekala.has-login')
  let isUsed = true
  fakeApi({
    'POST /auth/reset-password': ({ body }) => {
      expect(body).toEqual({ token: 'abc', email: 'hana+shop@example.com', password: 'a-new-password' })
      return isUsed ? [422, { message: 'Old', errors: { token: ['This link is too old.'] } }] : [204]
    },
  })
  const router = open('/reset-password#token=abc&email=hana%2Bshop%40example.com')

  await userEvent.type(screen.getByLabelText(/^New password/), 'a-new-password')
  await userEvent.click(screen.getByRole('button', { name: 'Save the password' }))
  expect((await screen.findByRole('alert')).textContent).toContain('This link is too old.')
  expect(screen.getByRole('link', { name: 'Ask for a new link' })).toBeTruthy()

  isUsed = false
  await userEvent.click(screen.getByRole('button', { name: 'Save the password' }))
  expect(await screen.findByText(/Your new password is saved/)).toBeTruthy()
  expect(router.state.location.pathname + router.state.location.hash).toBe('/login')
})

test('a link without its last part asks for a new one', () => {
  localStorage.removeItem('tekala.has-login')
  open('/reset-password')

  expect(screen.getByRole('alert').textContent).toContain('This link is not complete.')
  expect(screen.queryByLabelText(/^New password/)).toBeNull()
})
