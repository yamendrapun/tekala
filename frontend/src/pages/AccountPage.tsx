import { useQuery } from '@tanstack/react-query'
import { api, type User } from '../lib/api'

export function AccountPage() {
  const me = useQuery({
    queryKey: ['me'],
    queryFn: ({ signal }) => api<{ data: User }>('/me', { signal }),
  })

  return (
    <>
      <h1 className="text-3xl font-bold">My account</h1>

      {me.isPending && (
        <p role="status" className="mt-6">
          Loading...
        </p>
      )}
      {me.isError && (
        <p role="alert" className="mt-6">
          We could not load your account. Please try again.
        </p>
      )}
      {me.isSuccess && (
        <dl className="mt-6 grid max-w-md grid-cols-[auto_1fr] gap-x-6 gap-y-3 rounded-lg border border-stone-200 bg-white p-5">
          <dt className="text-stone-600">Name</dt>
          <dd className="wrap-anywhere">{me.data.data.name}</dd>
          <dt className="text-stone-600">Email</dt>
          <dd className="wrap-anywhere">{me.data.data.email}</dd>
        </dl>
      )}
    </>
  )
}
