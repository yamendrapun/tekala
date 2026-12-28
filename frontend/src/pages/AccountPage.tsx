import { LoadError } from '../components/LoadError'
import type { User } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function AccountPage() {
  const text = useText()
  const me = useApi<{ data: User }>('/me')
  usePageTitle(text.myAccount)

  return (
    <>
      <h1 className="text-3xl font-bold">{text.myAccount}</h1>

      {me.isPending && (
        <p role="status" className="mt-6">
          {text.loading}
        </p>
      )}
      {me.isError && (
        <div className="mt-6">
          <LoadError error={me.error} onRetry={me.refetch} />
        </div>
      )}
      {me.isSuccess && (
        <dl className="mt-6 grid max-w-md grid-cols-[auto_1fr] gap-x-6 gap-y-3 rounded-lg border border-stone-200 bg-white p-5">
          <dt className="text-stone-600">{text.name}</dt>
          <dd className="wrap-anywhere">{me.data.data.name}</dd>
          <dt className="text-stone-600">{text.email}</dt>
          <dd className="wrap-anywhere">{me.data.data.email}</dd>
        </dl>
      )}
    </>
  )
}
