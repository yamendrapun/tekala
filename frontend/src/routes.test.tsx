import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, test } from 'vitest'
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
