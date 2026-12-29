import { getLocale, type Locale } from '../text/locale'

/** An answer from the API that is not a success. See docs/api.md. */
export class ApiError extends Error {
  readonly status: number
  /** What is wrong with each field of a form */
  readonly errors: Record<string, string[]>

  constructor(status: number, message: string, errors: Record<string, string[]> = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

type Options = {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  signal?: AbortSignal
}

export type User = {
  id: number
  name: string
  email: string
  locale: Locale
  is_admin: boolean
  /** Shared by all visitors of the live demo, and can't change everything */
  is_demo: boolean
}

type Login = { data: { user: User; access_token: string } }

// Only in memory, never in localStorage, where a script on the page could steal it.
// After a reload, the refresh cookie gives a new one.
let accessToken: string | null = null
let refreshing: Promise<User> | null = null
let whenLoggedOut = () => {}

/** Called when the API no longer accepts the login. */
export function onLoggedOut(callback: () => void) {
  whenLoggedOut = callback
}

/** Every request to the API goes through here, so that the rules are in one place. */
export async function api<T>(path: string, options: Options = {}): Promise<T> {
  const usedToken = accessToken

  try {
    return await send<T>(path, options)
  } catch (error) {
    const isTooOld = error instanceof ApiError && error.status === 401 && usedToken !== null
    if (!isTooOld) throw error

    // Another request may already have a new token
    if (accessToken === usedToken) await refresh()

    return send<T>(path, options)
  }
}

export async function logIn(path: '/auth/login' | '/auth/register', body: unknown): Promise<User> {
  return remember(await send<Login>(path, { method: 'POST', body }))
}

/** Exchanges the refresh cookie for a new access token. Requests at the same time share one answer. */
export function refresh(): Promise<User> {
  refreshing ??= send<Login>('/auth/refresh', { method: 'POST' })
    .then(remember)
    .catch((error) => {
      if (error instanceof ApiError && error.status === 401) {
        accessToken = null
        whenLoggedOut()
      }
      throw error
    })
    .finally(() => {
      refreshing = null
    })

  return refreshing
}

export async function logOut(): Promise<void> {
  await send('/auth/logout', { method: 'POST' })
  accessToken = null
}

/** Without asking the API, which has ended the login already */
export function forgetToken() {
  accessToken = null
}

function remember({ data }: Login): User {
  accessToken = data.access_token
  return data.user
}

async function send<T>(path: string, options: Options): Promise<T> {
  const { method = 'GET', body, signal } = options
  // The browser itself writes the header of a form with a file
  const isFile = body instanceof FormData

  const response = await fetch(`/api/v1${path}`, {
    method,
    signal,
    headers: {
      Accept: 'application/json',
      'Accept-Language': getLocale(),
      ...(accessToken === null ? {} : { Authorization: `Bearer ${accessToken}` }),
      ...(body === undefined || isFile ? {} : { 'Content-Type': 'application/json' }),
    },
    body: body === undefined || isFile ? body : JSON.stringify(body),
  })

  // A server that is down answers with HTML or nothing at all
  const answer = await response.json().catch(() => null)

  if (!response.ok) {
    throw new ApiError(response.status, answer?.message ?? 'Something went wrong.', answer?.errors)
  }

  return answer as T
}
