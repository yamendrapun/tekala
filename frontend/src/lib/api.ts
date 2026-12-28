export type Locale = 'en' | 'ja'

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
  locale?: Locale
  signal?: AbortSignal
}

/** Every request to the API goes through here, so that the rules are in one place. */
export async function api<T>(path: string, options: Options = {}): Promise<T> {
  const { method = 'GET', body, locale = 'en', signal } = options

  const response = await fetch(`/api/v1${path}`, {
    method,
    signal,
    headers: {
      Accept: 'application/json',
      'Accept-Language': locale,
      ...(body === undefined ? {} : { 'Content-Type': 'application/json' }),
    },
    body: body === undefined ? undefined : JSON.stringify(body),
  })

  // A server that is down answers with HTML or nothing at all
  const answer = await response.json().catch(() => null)

  if (!response.ok) {
    throw new ApiError(response.status, answer?.message ?? 'Something went wrong.', answer?.errors)
  }

  return answer as T
}
