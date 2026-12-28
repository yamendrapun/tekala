import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test } from 'vitest'
import { fakeApi, open } from '../test-utils'
import type { Product } from './types'

const scarf: Product = {
  id: 1,
  slug: 'dhaka-scarf',
  name: 'Dhaka scarf',
  origin: 'nepal',
  price: 4800,
  stock: 8,
  rating: 4.5,
  reviews_count: 2,
  category: { slug: 'textiles', name: 'Textiles' },
  image: null,
}
const page = (products: Product[], meta = {}) => ({
  data: products,
  meta: { current_page: 1, last_page: 1, total: products.length, ...meta },
})
const categories = { 'GET /categories': () => [200, { data: [{ slug: 'paper', name: 'Paper', products_count: 3 }] }] as [number, unknown] }

test('the home page shows new crafts', async () => {
  fakeApi({ 'GET /products?per_page=4': () => [200, page([scarf])] })
  open('/')

  const link = await screen.findByRole('link', { name: 'Dhaka scarf' })
  expect(link.getAttribute('href')).toBe('/products/dhaka-scarf')
  expect(screen.getByText('¥4,800')).toBeTruthy()
  expect(screen.getByText('4.5 of 5 stars, 2 reviews')).toBeTruthy()
})

test('a list that can not be loaded can be tried again', async () => {
  let isDown = true
  fakeApi({ 'GET /products?per_page=4': () => (isDown ? [500, {}] : [200, page([scarf])]) })
  open('/')

  const alert = await screen.findByRole('alert')
  isDown = false
  await userEvent.click(within(alert).getByRole('button', { name: 'Try again' }))

  expect(await screen.findByText('Dhaka scarf')).toBeTruthy()
})

test('the filters are in the address and start at the first page', async () => {
  fakeApi({
    ...categories,
    'GET /products?page=2': () => [200, page([scarf], { current_page: 2, last_page: 2, total: 13 })],
    'GET /products?origin=nepal': () => [200, page([scarf], { total: 12 })],
    'GET /products?origin=nepal&category=paper': () => [200, page([])],
    'GET /products?origin=nepal&category=paper&min_price=100&max_price=900': () => [200, page([])],
    'GET /products': () => [200, page([scarf])],
  })
  const router = open('/products?page=2')
  const address = () => router.state.location.search
  expect(await screen.findByText('13 crafts')).toBeTruthy()

  await userEvent.click(screen.getByRole('radio', { name: 'Nepal' }))
  expect(await screen.findByText('12 crafts')).toBeTruthy()
  expect(address()).toBe('?origin=nepal')
  expect(screen.getByRole('heading', { name: 'From Nepal' })).toBeTruthy()

  await userEvent.click(screen.getByRole('radio', { name: 'Paper' }))
  expect(await screen.findByText(/No craft fits this/)).toBeTruthy()

  await userEvent.type(screen.getByLabelText('Lowest price in yen'), '100')
  await userEvent.type(screen.getByLabelText('Highest price in yen'), '900{Enter}')
  await waitFor(() => expect(address()).toBe('?origin=nepal&category=paper&min_price=100&max_price=900'))

  await userEvent.click(screen.getByRole('button', { name: 'Clear filters' }))
  expect(await screen.findByText('Dhaka scarf')).toBeTruthy()
  expect(address()).toBe('')
  expect(screen.getByLabelText<HTMLInputElement>('Lowest price in yen').value).toBe('')
})

test('the page links keep the filters', async () => {
  fakeApi({
    ...categories,
    'GET /products?sort=price&page=5': () => [200, page([scarf], { current_page: 5, last_page: 9, total: 100 })],
  })
  open('/products?sort=price&page=5')

  const pages = within(await screen.findByRole('navigation', { name: 'Pages' }))
  expect(pages.getAllByRole('link').map((link) => link.textContent)).toEqual(['Previous', '1', '4', '5', '6', '9', 'Next'])
  expect(pages.getByRole('link', { name: 'Page 5' }).getAttribute('aria-current')).toBe('page')
  expect(pages.getByRole('link', { name: 'Page 1' }).getAttribute('href')).toBe('/products?sort=price')
  expect(pages.getByRole('link', { name: 'Next' }).getAttribute('href')).toBe('/products?sort=price&page=6')
})

test('wrong filters show the message of the API', async () => {
  fakeApi({ ...categories, 'GET /products?min_price=abc': () => [422, { message: 'The min price must be a number.' }] })
  open('/products?min_price=abc')

  expect((await screen.findByRole('alert')).textContent).toContain('The min price must be a number.')
})

test('a visitor searches from any page', async () => {
  fakeApi({ ...categories, 'GET /products?search=tea+bowl': () => [200, page([scarf])] })
  open('/login')

  await userEvent.type(screen.getByRole('searchbox'), ' tea bowl {Enter}')

  expect(await screen.findByRole('heading', { name: 'Results for “tea bowl”' })).toBeTruthy()
})

test('the page of a craft shows its pictures and stock', async () => {
  const picture = (name: string) => ({ url: `/${name}.webp`, small_url: `/${name}-small.webp`, alt: name })
  fakeApi({
    'GET /products/dhaka-scarf': () => [
      200,
      { data: { ...scarf, stock: 2, description: 'Woven by hand.', images: [picture('front'), picture('back')] } },
    ],
  })
  open('/products/dhaka-scarf')

  expect(await screen.findByRole('heading', { name: 'Dhaka scarf' })).toBeTruthy()
  expect(screen.getByText('Only 2 left')).toBeTruthy()
  expect(screen.getByText('Woven by hand.')).toBeTruthy()
  expect(document.title).toBe('Dhaka scarf | Tekala')

  await userEvent.click(screen.getByRole('button', { name: 'Show picture 2' }))
  expect(screen.getByAltText('back').getAttribute('src')).toBe('/back.webp')
})

test('an unknown craft shows the not found page', async () => {
  fakeApi({ 'GET /products/nothing': () => [404, { message: 'We could not find this.' }] })
  open('/products/nothing')

  expect(await screen.findByRole('heading', { name: "We can't find this page" })).toBeTruthy()
})

test('the footer leads to the photographers and licences', async () => {
  fakeApi({
    'GET /products?per_page=4': () => [200, page([])],
    'GET /photo-credits': () => [
      200,
      {
        data: [
          {
            description: 'A tea bowl',
            title: 'Bowl 1',
            author: 'Hana',
            license: 'CC BY 4.0',
            license_url: 'https://creativecommons.org/licenses/by/4.0/',
            source_url: 'https://commons.wikimedia.org/wiki/File:Bowl_1.jpg',
          },
        ],
      },
    ],
  })
  open('/')
  await userEvent.click(screen.getByRole('link', { name: 'Photo credits' }))

  expect(await screen.findByText(/Hana/)).toBeTruthy()
  expect(screen.getByRole('link', { name: 'Bowl 1' }).getAttribute('href')).toContain('commons.wikimedia.org')
  expect(screen.getByRole('link', { name: 'CC BY 4.0' }).getAttribute('href')).toContain('creativecommons.org')
})
