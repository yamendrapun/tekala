import { useMutation } from '@tanstack/react-query'
import { Notice } from '../components/Notice'
import { ApiError } from '../lib/api'
import { useApi } from '../lib/useApi'
import { useText } from '../text/locale'
import { useAuth } from './auth-context'

/** Lets visitors of the live demo in with one click. A normal shop doesn't show it. */
export function DemoLogin() {
  const { logIn } = useAuth()
  const text = useText()
  const status = useApi<{ data: { is_demo: boolean } }>('/status')
  const { mutate, isPending, error } = useMutation({
    // Everybody may know this password, because the demo accounts can't be changed
    mutationFn: (name: 'customer' | 'admin') => logIn({ email: `${name}@example.com`, password: 'password' }),
  })

  if (!status.data?.data.is_demo) return null

  return (
    <section aria-labelledby="demo-login" className="mb-8">
      <h2 id="demo-login" className="mb-3 text-xl font-bold">
        {text.tryTheDemo}
      </h2>
      <Notice>{text.demoLogin}</Notice>

      {error && (
        <p role="alert" className="mb-4 text-red-800">
          {error instanceof ApiError ? error.message : text.noConnection}
        </p>
      )}

      <div className="grid gap-3 sm:grid-cols-2">
        {(['customer', 'admin'] as const).map((name) => (
          <button
            key={name}
            type="button"
            onClick={() => !isPending && mutate(name)}
            aria-disabled={isPending}
            className="rounded-lg border border-orange-900 bg-white px-4 py-3 text-center font-semibold text-orange-900 hover:bg-orange-50 aria-disabled:opacity-60"
          >
            {name === 'customer' ? text.logInAsCustomer : text.logInAsAdmin}
          </button>
        ))}
      </div>
    </section>
  )
}
