import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test } from 'vitest'
import type { AdminCategory, AdminCraft, AdminIdea } from '../../admin/types'
import { logOut } from '../../lib/api'
import { fakeApi, loginAs, open } from '../../test-utils'

const category: AdminCategory = { id: 3, slug: 'pottery', name_en: 'Pottery', name_ja: '陶器', position: 1, products_count: 2 }
const texts = {
  name_en: 'Tea bowl',
  name_ja: '抹茶碗',
  description_en: 'A bowl.',
  description_ja: '茶碗です。',
  origin: 'japan' as const,
}
const picture = (id: number, position: number) => ({
  id,
  url: `/${id}.webp`,
  small_url: `/${id}-small.webp`,
  alt_en: `Bowl ${id}`,
  alt_ja: `茶碗${id}`,
  position,
})
const craft: AdminCraft = {
  ...texts,
  id: 2,
  slug: 'tea-bowl',
  price: 3200,
  stock: 4,
  is_published: true,
  category,
  images: [picture(7, 1), picture(8, 2)],
}
const idea: AdminIdea = { ...texts, id: 5, product_id: 2, image: null, status: 'open', votes_count: 3 }
const page = (data: unknown[]): [number, unknown] => [200, { data, meta: { current_page: 1, last_page: 1, total: data.length } }]
const allCrafts = { 'GET /admin/products?per_page=50&page=1': () => page([craft]) }

beforeEach(() => localStorage.setItem('tekala.has-login', '1'))

afterEach(async () => {
  fakeApi({ 'POST /auth/logout': () => [204] })
  await logOut()
})

test('crafts are filtered and searched', async () => {
  fakeApi({
    ...loginAs(true),
    'GET /admin/products': () => page([craft, { ...craft, id: 9, name_en: 'Secret cup', is_published: false }]),
    'GET /admin/products?is_published=0': () => page([{ ...craft, id: 9, name_en: 'Secret cup', is_published: false }]),
    'GET /admin/products?is_published=0&search=cup': () => page([]),
  })
  const router = open('/admin/crafts')
  expect(await screen.findByRole('link', { name: 'Tea bowl' })).toBeTruthy()

  await userEvent.click(within(screen.getByRole('navigation', { name: 'Crafts' })).getByRole('link', { name: 'Hidden' }))
  await waitFor(() => expect(screen.queryByRole('link', { name: 'Tea bowl' })).toBeNull())
  expect(screen.getByRole('link', { name: 'Secret cup' }).getAttribute('href')).toBe('/admin/crafts/9')

  await userEvent.type(screen.getAllByRole('searchbox', { name: 'Search the crafts' }).at(-1)!, 'cup{Enter}')
  expect(router.state.location.search).toBe('?is_published=0&search=cup')
  expect(await screen.findByText('0 crafts')).toBeTruthy()
})

test('a new craft is saved, and its pictures come next', async () => {
  let sent: unknown
  let isTaken = true
  fakeApi({
    ...loginAs(true),
    'GET /admin/categories': () => [200, { data: [category] }],
    'POST /admin/products': ({ body }) => {
      sent = body
      return isTaken
        ? [422, { message: 'Wrong.', errors: { slug: ['This address is taken.'] } }]
        : [201, { data: { ...craft, images: [] } }]
    },
    'GET /admin/products/2': () => [200, { data: { ...craft, images: [], is_published: false } }],
  })
  const router = open('/admin/crafts/new')

  await userEvent.type(await screen.findByLabelText('Name in English'), 'Tea bowl')
  await userEvent.selectOptions(screen.getByLabelText('Kind of craft'), 'Pottery')
  await userEvent.type(screen.getByLabelText('Web address'), 'tea-bowl')
  expect(screen.queryByRole('checkbox')).toBeNull()
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))
  expect(await screen.findByText(/^This address is taken\. Small letters/)).toBeTruthy()
  expect(document.activeElement).toBe(screen.getByLabelText('Web address'))
  expect(sent).toMatchObject({ name_en: 'Tea bowl', category_id: '3', slug: 'tea-bowl' })

  isTaken = false
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))
  expect(await screen.findByText('There are no pictures yet.')).toBeTruthy()
  expect(router.state.location.pathname).toBe('/admin/crafts/2/pictures')
})

test('a craft is hidden with the checkbox', async () => {
  let sent: unknown
  fakeApi({
    ...loginAs(true),
    'GET /admin/categories': () => [200, { data: [category] }],
    'GET /admin/products/2': () => [200, { data: craft }],
    'PATCH /admin/products/2': ({ body }) => {
      sent = body
      return [200, { data: craft }]
    },
  })
  open('/admin/crafts/2')

  await userEvent.click(await screen.findByRole('checkbox', { name: 'Customers can see it in the shop' }))
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))
  expect(await screen.findByText('Saved.')).toBeTruthy()
  expect(sent).toMatchObject({ is_published: false, price: '3200', category_id: '3' })
})

test('a craft that was ordered stays, and an unused one is deleted', async () => {
  let wasOrdered = true
  const requests = fakeApi({
    ...loginAs(true),
    'GET /admin/categories': () => [200, { data: [category] }],
    'GET /admin/products/2': () => [200, { data: craft }],
    'GET /admin/products': () => page([]),
    'DELETE /admin/products/2': () => (wasOrdered ? [409, { message: 'Please hide it instead.' }] : [204]),
  })
  open('/admin/crafts/2')

  const remove = async () => {
    await userEvent.click(await screen.findByRole('button', { name: 'Delete the craft' }))
    await userEvent.click(screen.getByRole('button', { name: 'Yes, remove it' }))
  }
  await remove()
  expect((await screen.findByRole('alert')).textContent).toBe('Please hide it instead.')

  wasOrdered = false
  await remove()
  expect(await screen.findByText('0 crafts')).toBeTruthy()
  // It would be a 404
  expect(requests.slice(requests.lastIndexOf('DELETE /admin/products/2'))).not.toContain('GET /admin/products/2')
})

test('pictures are added and moved', async () => {
  let images = [picture(7, 1), picture(8, 3)]
  let sent: Record<string, unknown> = {}
  fakeApi({
    ...loginAs(true),
    'GET /admin/products/2': () => [200, { data: { ...craft, images } }],
    'PATCH /admin/images/8': ({ body }) => {
      sent = body as typeof sent
      images = [picture(8, 1), picture(7, 2)]
      return [200, { data: images[0] }]
    },
    'POST /admin/products/2/images': ({ body }) => {
      sent = body as typeof sent
      images = [...images, picture(9, 3)]
      return [201, { data: images[2] }]
    },
  })
  open('/admin/crafts/2/pictures')
  const shown = () => within(screen.getByRole('main')).getAllByRole('img').map((image) => image.getAttribute('alt'))

  // Position 3 is the second picture, because a deleted one left a gap
  await userEvent.click(await screen.findByRole('button', { name: 'Move forward: Picture 2' }))
  await waitFor(() => expect(shown()).toEqual(['Bowl 8', 'Bowl 7']))
  expect(sent).toEqual({ position: 1 })

  await userEvent.upload(screen.getByLabelText('Picture'), new File(['x'], 'bowl.png', { type: 'image/png' }))
  await userEvent.type(screen.getByLabelText('What it shows, in English'), 'From above')
  await userEvent.click(screen.getByRole('button', { name: 'Add a picture' }))
  expect(await screen.findByText('The picture is added.')).toBeTruthy()
  // jsdom sends an empty file in place of the chosen one
  expect(sent.image).toBeInstanceOf(File)
  expect(sent.alt_en).toBe('From above')
  expect(screen.getByLabelText<HTMLInputElement>('What it shows, in English').value).toBe('')
  expect(shown()).toHaveLength(3)
})

test('the stock changes by a number with a reason', async () => {
  let stock = 4
  let sent: unknown
  fakeApi({
    ...loginAs(true),
    'GET /admin/products/2': () => [200, { data: { ...craft, stock } }],
    'GET /admin/products/2/stock': () =>
      page([
        { change: -1, reason: 'order', order_number: 'TK-ABCD2345', changed_by: null, created_at: '2030-01-01T00:00:00Z' },
        { change: 5, reason: 'restock', order_number: null, changed_by: 'Admin', created_at: '2030-01-01T00:00:00Z' },
      ]),
    'POST /admin/products/2/stock': ({ body }) => {
      sent = body
      stock = 2
      return [200, { data: { ...craft, stock } }]
    },
  })
  open('/admin/crafts/2/stock')

  expect((await screen.findByRole('link', { name: 'TK-ABCD2345' })).getAttribute('href')).toBe('/admin/orders/TK-ABCD2345')
  expect(screen.getByText('+5')).toBeTruthy()
  await userEvent.type(screen.getByLabelText('How many come or go'), '-2')
  await userEvent.selectOptions(screen.getByLabelText('Reason'), 'correction')
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))

  expect(await screen.findByText('2 in stock')).toBeTruthy()
  expect(sent).toEqual({ change: '-2', reason: 'correction' })
})

test('a kind of craft is added, and one with crafts stays', async () => {
  let categories = [category]
  fakeApi({
    ...loginAs(true),
    'GET /admin/categories': () => [200, { data: categories }],
    'POST /admin/categories': ({ body }) => {
      categories = [category, { ...(body as AdminCategory), id: 4, products_count: 0 }]
      return [201, { data: categories[1] }]
    },
    'DELETE /admin/categories/3': () => [409, { message: 'This category still has crafts.' }],
  })
  open('/admin/categories')

  await userEvent.click(await screen.findByRole('button', { name: 'Remove: Pottery' }))
  await userEvent.click(screen.getByRole('button', { name: 'Yes, remove it' }))
  expect((await screen.findByRole('alert')).textContent).toBe('This category still has crafts.')

  await userEvent.click(screen.getByRole('button', { name: 'Add a kind of craft' }))
  await userEvent.type(screen.getByLabelText('Name in English'), 'Paper')
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))
  expect(await screen.findByRole('heading', { name: 'Paper' })).toBeTruthy()
  expect(screen.queryByLabelText('Name in English')).toBeNull()
})

test('closing a vote names the number of voters and can not be taken back', async () => {
  let current = idea
  let sent: unknown
  fakeApi({
    ...loginAs(true),
    ...allCrafts,
    'GET /admin/product-ideas/5': () => [200, { data: current }],
    'PATCH /admin/product-ideas/5': ({ body }) => {
      sent = body
      current = { ...idea, status: 'in_shop' }
      return [200, { data: current }]
    },
  })
  open('/admin/ideas/5')

  expect((await screen.findByLabelText<HTMLSelectElement>('Craft in the shop')).value).toBe('2')
  await userEvent.click(screen.getByRole('button', { name: 'Close the vote' }))
  expect(screen.getByRole('group', { name: /email 3 voters\?/ })).toBeTruthy()
  await userEvent.click(screen.getByRole('button', { name: 'Yes, close it' }))

  expect(await screen.findByText(/The vote is closed/)).toBeTruthy()
  expect(sent).toEqual({ status: 'in_shop' })
  expect(screen.queryByLabelText('Status')).toBeNull()
})

test('a new vote is saved and gets a picture', async () => {
  let current = { ...idea, product_id: null }
  let sent: Record<string, unknown> = {}
  fakeApi({
    ...loginAs(true),
    ...allCrafts,
    'POST /admin/product-ideas': ({ body }) => {
      sent = body as typeof sent
      return [201, { data: current }]
    },
    'GET /admin/product-ideas/5': () => [200, { data: current }],
    'POST /admin/product-ideas/5/image': ({ body }) => {
      sent = body as typeof sent
      current = { ...current, image: { url: '/a.webp', small_url: '/a-small.webp' } }
      return [200, { data: current }]
    },
  })
  const router = open('/admin/ideas/new')

  await userEvent.type(await screen.findByLabelText('Name in English'), 'Tea bowl')
  await userEvent.click(screen.getByRole('button', { name: 'Save' }))
  await userEvent.upload(await screen.findByLabelText('Picture'), new File(['x'], 'bowl.png', { type: 'image/png' }))
  expect(router.state.location.pathname).toBe('/admin/ideas/5')
  expect(sent).toMatchObject({ name_en: 'Tea bowl', status: 'open', product_id: '' })

  await userEvent.click(screen.getByRole('button', { name: 'Save the picture' }))
  expect(await screen.findByRole('img', { name: 'Tea bowl' })).toBeTruthy()
  expect(sent.image).toBeInstanceOf(File)
})
