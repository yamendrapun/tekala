import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, expect, test } from 'vitest'
import { logOut } from '../lib/api'
import { fakeApi, open } from '../test-utils'

const hana = { id: 1, name: 'Hana Sato', email: 'hana@example.com', locale: 'en', is_admin: false }
const loggedIn = (token: string) => ({ data: { user: hana, access_token: token } })

afterEach(async () => {
  // The access token stays in memory between tests
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

async function fillIn(label: string, text: string) {
  await userEvent.type(await screen.findByLabelText(label), text)
}

test('a visitor logs in and comes back to the page they wanted', async () => {
  fakeApi({
    'POST /auth/login': ({ body }) => {
      expect(body).toEqual({ email: 'hana@example.com', password: 'secret-word' })
      return [200, loggedIn('first')]
    },
    'GET /me': ({ token }) => (token === 'Bearer first' ? [200, { data: hana }] : [401, {}]),
  })
  const router = open('/account?from=mail')

  expect(await screen.findByRole('heading', { name: 'Log in' })).toBeTruthy()
  await fillIn('Email', 'hana@example.com')
  await fillIn('Password', 'secret-word')
  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))

  expect(await screen.findByText('Now: hana@example.com')).toBeTruthy()
  expect(router.state.location).toMatchObject({ pathname: '/account', search: '?from=mail' })
})

test('the token is never saved in the browser', async () => {
  fakeApi({ 'POST /auth/login': () => [200, loggedIn('very-secret')], 'GET /me': () => [200, { data: hana }] })
  open('/login')

  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))
  await screen.findByRole('heading', { name: 'My account' })

  expect(JSON.stringify({ ...localStorage, ...sessionStorage })).not.toContain('very-secret')
})

test('a wrong login is explained next to the field', async () => {
  fakeApi({ 'POST /auth/login': () => [422, { message: 'Wrong.', errors: { email: ['We do not know this login.'] } }] })
  open('/login')

  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))

  expect(await screen.findByText('We do not know this login.')).toBeTruthy()
  expect(document.activeElement).toBe(screen.getByLabelText('Email'))
})

test('too many tries show the message of the API', async () => {
  fakeApi({ 'POST /auth/login': () => [429, { message: 'Please wait a moment.' }] })
  open('/login')

  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))

  expect((await screen.findByRole('alert')).textContent).toBe('Please wait a moment.')
})

test('a customer is still logged in after a reload', async () => {
  localStorage.setItem('tekala.has-login', '1')
  fakeApi({ 'POST /auth/refresh': () => [200, loggedIn('new')], 'GET /me': () => [200, { data: hana }] })

  open('/account')

  expect(await screen.findByDisplayValue('Hana Sato')).toBeTruthy()
})

test('a visitor without a login does not ask for a new token', async () => {
  const requests = fakeApi({ 'GET /products?per_page=4': () => [200, { data: [] }] })

  open('/')

  expect(await screen.findByRole('link', { name: 'Log in' })).toBeTruthy()
  expect(requests).toEqual(['GET /products?per_page=4'])
})

test('an access token that is too old is replaced without the customer noticing', async () => {
  const requests = fakeApi({
    'POST /auth/login': () => [200, loggedIn('old')],
    'POST /auth/refresh': () => [200, loggedIn('new')],
    'GET /me': ({ token }) => (token === 'Bearer new' ? [200, { data: hana }] : [401, {}]),
  })
  open('/login')

  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))

  expect(await screen.findByDisplayValue('Hana Sato')).toBeTruthy()
  expect(requests.filter((name) => name !== 'GET /status')).toEqual(['POST /auth/login', 'GET /me', 'POST /auth/refresh', 'GET /me'])
})

test('a login that has ended leads to the login page', async () => {
  localStorage.setItem('tekala.has-login', '1')
  fakeApi({ 'POST /auth/refresh': () => [401, { message: 'Please log in.' }] })

  open('/account')

  expect(await screen.findByRole('heading', { name: 'Log in' })).toBeTruthy()
  expect(localStorage.getItem('tekala.has-login')).toBeNull()
})

test('a customer can log out', async () => {
  const requests = fakeApi({
    'POST /auth/login': () => [200, loggedIn('first')],
    'POST /auth/logout': () => [204],
    'GET /me': () => [200, { data: hana }],
  })
  open('/login')
  await userEvent.click(screen.getByRole('button', { name: 'Log in' }))

  await userEvent.click(await screen.findByRole('button', { name: 'Log out' }))

  expect(await screen.findByRole('link', { name: 'Log in' })).toBeTruthy()
  expect(requests).toContain('POST /auth/logout')
})

test('a new customer creates an account', async () => {
  fakeApi({
    'POST /auth/register': ({ body }) => {
      expect(body).toEqual({ name: 'Hana Sato', email: 'hana@example.com', password: 'secret-word' })
      return [201, loggedIn('first')]
    },
    'GET /me': () => [200, { data: hana }],
  })
  open('/register')

  await fillIn('Name', 'Hana Sato')
  await fillIn('Email', 'hana@example.com')
  await fillIn('Password', 'secret-word')
  await userEvent.click(screen.getByRole('button', { name: 'Create account' }))

  expect(await screen.findByRole('heading', { name: 'My account' })).toBeTruthy()
})

test('the live demo says before the registration that accounts are deleted', async () => {
  fakeApi({ 'GET /status': () => [200, { data: { is_demo: true } }] })
  open('/register')

  expect(await screen.findByText(/all accounts, orders and reviews are deleted/)).toBeTruthy()
})

test('a visitor of the live demo enters with one click', async () => {
  fakeApi({
    'GET /status': () => [200, { data: { is_demo: true } }],
    'POST /auth/login': ({ body }) => {
      expect(body).toEqual({ email: 'admin@example.com', password: 'password' })
      return [200, loggedIn('first')]
    },
    'GET /me': () => [200, { data: hana }],
  })
  open('/login')

  await userEvent.click(await screen.findByRole('button', { name: 'Enter as the admin' }))

  expect(await screen.findByRole('heading', { name: 'My account' })).toBeTruthy()
})

test('a normal shop shows no demo accounts', async () => {
  const requests = fakeApi({ 'GET /status': () => [200, { data: { is_demo: false } }] })
  open('/login')

  await screen.findByRole('heading', { name: 'Log in' })
  await waitFor(() => expect(requests).toContain('GET /status'))

  expect(screen.queryByRole('button', { name: 'Enter as the admin' })).toBeNull()
})
