import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, expect, test } from 'vitest'
import { logOut } from '../lib/api'
import type { ProductDetail } from '../products/types'
import { fakeApi, open } from '../test-utils'
import type { Review } from './types'

const scarf: ProductDetail = {
  id: 1,
  slug: 'dhaka-scarf',
  name: 'Dhaka scarf',
  origin: 'nepal',
  price: 4800,
  stock: 8,
  rating: null,
  reviews_count: 0,
  category: { slug: 'textiles', name: 'Textiles' },
  image: null,
  description: 'Woven by hand.',
  images: [],
  can_review: null,
  my_review: null,
  product_idea: null,
}
const other: Review = { id: 1, rating: 4, comment: 'Light and warm.', author: 'T. K.', is_mine: false, created_at: '2030-01-01T00:00:00Z' }
const mine: Review = { ...other, id: 2, rating: 5, comment: 'Lovely.', author: 'H. S.', is_mine: true }

const page = (data: Review[], meta = {}): [number, unknown] => [
  200,
  { data, meta: { current_page: 1, last_page: 1, total: data.length, ...meta } },
]
const login = {
  'POST /auth/refresh': () =>
    [200, { data: { user: { id: 1, name: 'Hana', email: 'hana@example.com', locale: 'en', is_admin: false }, access_token: 'a' } }] as [number, unknown],
}
const LIST = 'GET /products/dhaka-scarf/reviews'

afterEach(async () => {
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

test('a visitor reads the reviews in pages and can log in to write one', async () => {
  fakeApi({
    'GET /products/dhaka-scarf': () => [200, { data: { ...scarf, rating: 4, reviews_count: 21 } }],
    [`${LIST}?page=1`]: () => page([other], { last_page: 2, total: 21 }),
    [`${LIST}?page=2`]: () => page([{ ...other, id: 3, comment: 'The oldest one.' }], { current_page: 2, last_page: 2, total: 21 }),
  })
  const router = open('/products/dhaka-scarf')

  expect(await screen.findByText('Light and warm.')).toBeTruthy()
  expect(screen.getByText('4 stars')).toBeTruthy()
  expect(screen.queryByRole('button', { name: 'Write a review' })).toBeNull()

  await userEvent.click(screen.getByRole('link', { name: 'Page 2' }))
  expect(await screen.findByText('The oldest one.')).toBeTruthy()
  expect(router.state.location.search + router.state.location.hash).toBe('?reviews=2#reviews')

  await userEvent.click(screen.getByRole('link', { name: 'Log in to review it' }))
  expect(router.state.location.state).toEqual({ from: '/products/dhaka-scarf' })
})

test('somebody who did not buy the craft gets no form', async () => {
  localStorage.setItem('tekala.has-login', '1')
  fakeApi({
    ...login,
    'GET /products/dhaka-scarf': () => [200, { data: { ...scarf, can_review: false } }],
    [`${LIST}?page=1`]: () => page([]),
  })
  open('/products/dhaka-scarf')

  expect(await screen.findByText('Customers who bought this craft can review it.')).toBeTruthy()
  expect(await screen.findByText('No reviews yet.')).toBeTruthy()
  expect(screen.queryByRole('button', { name: 'Write a review' })).toBeNull()
})

test('a customer writes, changes and removes their review', async () => {
  localStorage.setItem('tekala.has-login', '1')
  let review: Review | null = null
  const saved: unknown[] = []
  fakeApi({
    ...login,
    // Without the login, the answer would be the one for a visitor
    'GET /products/dhaka-scarf': ({ token }) => [
      200,
      { data: { ...scarf, can_review: token ? review === null : null, my_review: review } },
    ],
    [`${LIST}?page=1`]: () => page(review ? [review, other] : [other]),
    'POST /products/dhaka-scarf/reviews': ({ body }) => {
      saved.push(body)
      if (!(body as { rating?: string }).rating) return [422, { message: 'Wrong', errors: { rating: ['Please choose the stars.'] } }]
      review = mine
      return [201, { data: review }]
    },
    'PATCH /reviews/2': ({ body }) => {
      saved.push(body)
      review = { ...mine, rating: 3 }
      return [200, { data: review }]
    },
    'DELETE /reviews/2': () => {
      review = null
      return [204]
    },
  })
  open('/products/dhaka-scarf')

  await userEvent.click(await screen.findByRole('button', { name: 'Write a review' }))
  await userEvent.type(screen.getByLabelText('Comment (optional)'), 'Lovely.')
  await userEvent.click(screen.getByRole('button', { name: 'Save the review' }))
  expect(await screen.findByText('Please choose the stars.')).toBeTruthy()
  expect(document.activeElement).toBe(screen.getByRole('radio', { name: '1 star' }))

  await userEvent.click(screen.getByRole('radio', { name: '5 stars' }))
  await userEvent.click(screen.getByRole('button', { name: 'Save the review' }))
  const own = (await screen.findByRole('button', { name: 'Remove' })).closest('section')!
  expect(within(own).getByText('Lovely.')).toBeTruthy()
  // Above the list, and not in the list again
  expect(screen.getAllByText('Lovely.')).toHaveLength(1)

  await userEvent.click(screen.getByRole('button', { name: 'Change' }))
  expect(screen.getByRole<HTMLInputElement>('radio', { name: '5 stars' }).checked).toBe(true)
  await userEvent.click(screen.getByRole('radio', { name: '3 stars' }))
  await userEvent.click(screen.getByRole('button', { name: 'Save the review' }))
  expect(await screen.findByText('3 stars')).toBeTruthy()
  expect(saved).toEqual([{ comment: 'Lovely.' }, { rating: '5', comment: 'Lovely.' }, { rating: '3', comment: 'Lovely.' }])

  await userEvent.click(screen.getByRole('button', { name: 'Remove' }))
  await userEvent.click(screen.getByRole('button', { name: 'Yes, remove it' }))
  await waitFor(() => expect(screen.getByRole('button', { name: 'Write a review' })).toBeTruthy())
  expect(screen.queryByText('Lovely.')).toBeNull()
})
