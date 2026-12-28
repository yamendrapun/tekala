import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import { createMemoryRouter, RouterProvider } from 'react-router'
import { vi } from 'vitest'
import { AuthProvider } from './auth/AuthProvider'
import { routes } from './routes'

/** Shows the page at this address, like a browser would. */
export function open(address: string) {
  const router = createMemoryRouter(routes, { initialEntries: [address] })
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false } } })

  render(
    <QueryClientProvider client={queryClient}>
      <AuthProvider>
        <RouterProvider router={router} />
      </AuthProvider>
    </QueryClientProvider>,
  )

  return router
}

type Request = { token: string | null; body: unknown }

/** Stands in for the API. Each entry answers one address, such as "POST /auth/login". */
export function fakeApi(answers: Record<string, (request: Request) => [status: number, body?: unknown]>) {
  const requests: string[] = []

  vi.stubGlobal('fetch', async (url: string, init: RequestInit) => {
    const name = `${init.method} ${url.replace('/api/v1', '')}`
    requests.push(name)

    const token = new Headers(init.headers).get('Authorization')
    const [status, body] = answers[name]?.({ token, body: init.body && JSON.parse(String(init.body)) }) ?? [404, {}]

    return new Response(body === undefined ? null : JSON.stringify(body), { status })
  })

  return requests
}
