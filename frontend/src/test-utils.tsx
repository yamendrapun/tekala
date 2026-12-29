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

/** The answer for somebody who is logged in already. Needs "tekala.has-login" in the localStorage. */
export const loginAs = (is_admin: boolean, is_demo = false) => ({
  'POST /auth/refresh': (): [number, unknown] => [
    200,
    { data: { user: { id: 1, name: 'Admin', email: 'admin@example.com', locale: 'en', is_admin, is_demo }, access_token: 'a' } },
  ],
})

type Request = { token: string | null; body: unknown }

/** Stands in for the API. Each entry answers one address, such as "POST /auth/login". */
export function fakeApi(answers: Record<string, (request: Request) => [status: number, body?: unknown]>) {
  const requests: string[] = []

  vi.stubGlobal('fetch', async (url: string, init: RequestInit) => {
    const name = `${init.method} ${url.replace('/api/v1', '')}`
    requests.push(name)

    const token = new Headers(init.headers).get('Authorization')
    const [status, body] = answers[name]?.({ token, body: read(init.body) }) ?? [404, {}]

    return new Response(body === undefined ? null : JSON.stringify(body), { status })
  })

  return requests
}

function read(body: RequestInit['body']): unknown {
  if (body instanceof FormData) return Object.fromEntries(body)
  return body && JSON.parse(String(body))
}
