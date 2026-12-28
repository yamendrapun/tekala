import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { expect, test, vi } from 'vitest'
import { routes } from './routes'

function open(address: string) {
  const router = createMemoryRouter(routes, { initialEntries: [address] })
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })

  render(
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

test('the home page says that the API works', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue(Response.json({ data: { name: 'Tekala', status: 'ok' } })))

  open('/')

  expect(await screen.findByText('The API and the database work.')).toBeTruthy()
})

test('the home page says when the API is down', async () => {
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))

  open('/')

  expect(await screen.findByText('The API does not answer.')).toBeTruthy()
})

test('an unknown address shows the not found page', () => {
  open('/nothing-here')

  expect(screen.getByRole('heading', { name: "We can't find this page" })).toBeTruthy()
})
