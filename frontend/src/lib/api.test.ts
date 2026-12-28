import { expect, test, vi } from 'vitest'
import { setLocale } from '../text/locale'
import { api, ApiError } from './api'

function answerWith(status: number, body: string | null) {
  const fetch = vi.fn<typeof globalThis.fetch>().mockResolvedValue(new Response(body, { status }))
  vi.stubGlobal('fetch', fetch)
  return fetch
}

test('asks in the chosen language', async () => {
  const fetch = answerWith(200, '{"data":[]}')

  setLocale('ja')

  await expect(api('/products')).resolves.toEqual({ data: [] })

  expect(fetch).toHaveBeenCalledWith(
    '/api/v1/products',
    expect.objectContaining({ headers: expect.objectContaining({ 'Accept-Language': 'ja' }) }),
  )
})

test('keeps the message and the wrong fields of an error', async () => {
  answerWith(422, '{"message":"Check the form.","errors":{"email":["Required."]}}')

  const error = await api('/auth/login', { method: 'POST', body: {} }).catch((e) => e)

  expect(error).toBeInstanceOf(ApiError)
  expect(error).toMatchObject({ status: 422, message: 'Check the form.', errors: { email: ['Required.'] } })
})

test('gives a clear error when the server sends no JSON', async () => {
  answerWith(502, '<html>Bad gateway</html>')

  await expect(api('/status')).rejects.toMatchObject({ status: 502, message: 'Something went wrong.' })
})

test('accepts an answer without content', async () => {
  answerWith(204, null)

  await expect(api('/auth/logout', { method: 'POST' })).resolves.toBeNull()
})
