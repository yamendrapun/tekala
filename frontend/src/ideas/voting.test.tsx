import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, expect, test } from 'vitest'
import { logOut } from '../lib/api'
import { fakeApi, open } from '../test-utils'
import type { Idea } from './types'

const bowl: Idea = {
  id: 3,
  name: 'Singing bowl',
  description: 'It hums.',
  origin: 'nepal',
  image: null,
  status: 'open',
  votes_count: 1,
  has_voted: null,
  product_slug: null,
}
const chime: Idea = { ...bowl, id: 4, name: 'Wind chime', origin: 'japan', status: 'planned', votes_count: 0 }

const page = (data: Idea[], meta = {}): [number, unknown] => [
  200,
  { data, meta: { current_page: 1, last_page: 1, total: data.length, ...meta } },
]
const login = {
  'POST /auth/refresh': () =>
    [200, { data: { user: { id: 1, name: 'Hana', email: 'hana@example.com', locale: 'en', is_admin: false }, access_token: 'a' } }] as [number, unknown],
}

afterEach(async () => {
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

test('a visitor sees the votes and can log in to vote', async () => {
  fakeApi({
    'GET /product-ideas': () => page([bowl, chime], { last_page: 2 }),
    'GET /product-ideas?page=2': () => page([{ ...bowl, id: 5, name: 'Felt slippers' }], { current_page: 2, last_page: 2 }),
  })
  const router = open('/vote')

  expect(await screen.findByRole('heading', { name: 'Singing bowl' })).toBeTruthy()
  expect(screen.getByText('1 vote')).toBeTruthy()
  expect(screen.getByText('Coming soon')).toBeTruthy()
  expect(screen.queryByRole('button', { name: /^Vote:/ })).toBeNull()

  await userEvent.click(screen.getByRole('link', { name: 'Page 2' }))
  expect(await screen.findByRole('heading', { name: 'Felt slippers' })).toBeTruthy()

  await userEvent.click(screen.getByRole('link', { name: 'Log in to vote' }))
  expect(router.state.location.state).toEqual({ from: '/vote?page=2' })
})

test('a customer votes and takes the vote back, and the list keeps its order', async () => {
  localStorage.setItem('tekala.has-login', '1')
  const requests = fakeApi({
    ...login,
    'GET /product-ideas': ({ token }) => page([bowl, chime].map((idea) => ({ ...idea, has_voted: token ? false : null }))),
    'PUT /product-ideas/4/vote': () => [200, { data: { ...chime, votes_count: 9, has_voted: true } }],
    'DELETE /product-ideas/4/vote': () => [200, { data: { ...chime, votes_count: 8, has_voted: false } }],
  })
  open('/vote')

  const button = await screen.findByRole('button', { name: 'Vote: Wind chime', pressed: false })
  await userEvent.click(button)
  expect(await screen.findByRole('button', { name: 'Vote: Wind chime', pressed: true })).toBeTruthy()
  expect(screen.getByText('9 votes')).toBeTruthy()
  // Now it has the most votes, but it doesn't jump away
  expect(screen.getAllByRole('heading', { level: 2 }).map((heading) => heading.textContent)).toEqual(['Singing bowl', 'Wind chime'])

  await userEvent.click(button)
  expect(await screen.findByText('8 votes')).toBeTruthy()
  expect(requests.filter((name) => name === 'GET /product-ideas')).toHaveLength(1)
})

test('a vote that comes too late is explained, and the list is asked again', async () => {
  localStorage.setItem('tekala.has-login', '1')
  const requests = fakeApi({
    ...login,
    'GET /product-ideas': () => page([{ ...bowl, has_voted: false }]),
    'PUT /product-ideas/3/vote': () => [409, { message: 'Voting is over.' }],
  })
  open('/vote')

  await userEvent.click(await screen.findByRole('button', { name: 'Vote: Singing bowl' }))

  expect((await screen.findByRole('alert')).textContent).toBe('Voting is over.')
  expect(requests.filter((name) => name === 'GET /product-ideas')).toHaveLength(2)
})

test('a craft that has arrived leads to the shop', async () => {
  fakeApi({
    'GET /product-ideas': () => page([]),
    'GET /product-ideas?status=in_shop': () => page([{ ...bowl, status: 'in_shop', product_slug: 'singing-bowl' }]),
  })
  open('/vote')
  expect(await screen.findByText('There is nothing to vote for right now.')).toBeTruthy()

  await userEvent.click(screen.getByRole('link', { name: 'Already in the shop' }))

  const link = await screen.findByRole('link', { name: 'See it: Singing bowl' })
  expect(link.getAttribute('href')).toBe('/products/singing-bowl')
  expect(screen.queryByRole('link', { name: 'Log in to vote' })).toBeNull()
})

test('a customer votes on the page of a sold-out craft', async () => {
  localStorage.setItem('tekala.has-login', '1')
  const jug = {
    id: 13,
    slug: 'jug',
    name: 'Copper jug',
    origin: 'nepal',
    price: 9800,
    stock: 0,
    rating: null,
    reviews_count: 0,
    category: { slug: 'metal', name: 'Metal' },
    image: null,
    description: 'Hammered.',
    images: [],
    can_review: false,
    my_review: null,
    product_idea: { ...bowl, has_voted: false },
  }
  fakeApi({
    ...login,
    'GET /products/jug': () => [200, { data: jug }],
    'GET /products/jug/reviews?page=1': () => page([]),
    'PUT /product-ideas/3/vote': () => [200, { data: { ...bowl, votes_count: 2, has_voted: true } }],
  })
  open('/products/jug')

  const box = (await screen.findByRole('heading', { name: 'Shall we bring it back?' })).closest('section')!
  await userEvent.click(within(box).getByRole('button', { name: /^Vote/ }))

  expect(await within(box).findByText('2 votes')).toBeTruthy()
  expect(within(box).getByRole('button', { name: /^Vote/, pressed: true })).toBeTruthy()
})
