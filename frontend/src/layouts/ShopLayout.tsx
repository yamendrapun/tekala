import { useMutation } from '@tanstack/react-query'
import { Link, Outlet } from 'react-router'
import { useAuth } from '../auth/auth-context'

export function ShopLayout() {
  return (
    <div className="flex min-h-screen flex-col bg-stone-50 text-stone-900">
      <header className="border-b border-stone-200 bg-white">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-2">
          <Link to="/" className="py-2 text-xl font-bold">
            Tekala
          </Link>
          <AccountLinks />
        </div>
      </header>

      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-10">
        <Outlet />
      </main>

      <footer className="border-t border-stone-200 bg-white">
        <p className="mx-auto max-w-6xl px-4 py-4 text-sm text-stone-600">
          This is a demo shop. Nothing is really sold here.
        </p>
      </footer>
    </div>
  )
}

function AccountLinks() {
  const { user, isLoading, logOut } = useAuth()
  const { mutate, isPending, isError } = useMutation({ mutationFn: logOut })

  // Shows nothing at first, instead of "Log in" for a moment
  if (isLoading) return null

  if (user === null) {
    return (
      <Link to="/login" className="px-2 py-3 hover:underline">
        Log in
      </Link>
    )
  }

  return (
    <div className="flex items-center gap-2">
      {isError && <p role="alert">Please try again.</p>}
      <Link to="/account" className="px-2 py-3 hover:underline">
        My account
      </Link>
      <button type="button" onClick={() => mutate()} disabled={isPending} className="px-2 py-3 hover:underline">
        Log out
      </button>
    </div>
  )
}
