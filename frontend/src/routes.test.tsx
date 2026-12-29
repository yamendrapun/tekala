import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test, vi } from 'vitest'
import { fakeApi, open } from './test-utils'

test('an unknown address shows the not found page', () => {
  open('/nothing-here')

  expect(screen.getByRole('heading', { name: "We can't find this page" })).toBeTruthy()
  expect(document.title).toBe("We can't find this page | Tekala")
})

test('the language changes the page and asks the API again', async () => {
  const requests = fakeApi({ 'GET /products?per_page=4': () => [200, { data: [] }] })
  open('/')

  await userEvent.click(await screen.findByRole('button', { name: '日本語' }))

  expect(await screen.findByRole('heading', { name: 'ネパールと日本の手しごと' })).toBeTruthy()
  expect(document.documentElement.lang).toBe('ja')
  expect(localStorage.getItem('tekala.locale')).toBe('ja')
  expect(requests).toHaveLength(2)
})

test('the keyboard starts at the content of a new page, and stays at a filter', async () => {
  fakeApi({ 'GET /products': () => [200, { data: [], meta: { current_page: 1, last_page: 1, total: 0 } }] })
  open('/nothing-here')
  expect(document.activeElement).toBe(document.body)

  await userEvent.click(screen.getByRole('link', { name: 'Shop' }))
  await screen.findByText('0 crafts')
  expect(document.activeElement).toBe(screen.getByRole('main'))

  await userEvent.selectOptions(screen.getByLabelText('Sort'), 'price')
  expect(document.activeElement).toBe(screen.getByLabelText('Sort'))
})

test('a bug on one page leaves the menu usable', async () => {
  vi.spyOn(console, 'error').mockImplementation(() => {})
  fakeApi({ 'GET /products?per_page=4': () => [200, { data: 'not a list' }] })
  open('/')

  expect(await screen.findByRole('heading', { name: 'Sorry, something went wrong on this page' })).toBeTruthy()
  await userEvent.click(screen.getByRole('link', { name: 'Photo credits' }))
  expect(await screen.findByRole('heading', { name: 'Photo credits' })).toBeTruthy()
  vi.restoreAllMocks()
})
