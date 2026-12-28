import { Link, Outlet } from 'react-router'

export function ShopLayout() {
  return (
    <div className="flex min-h-screen flex-col bg-stone-50 text-stone-900">
      <header className="border-b border-stone-200 bg-white">
        <div className="mx-auto max-w-6xl px-4 py-4">
          <Link to="/" className="text-xl font-bold">
            Tekala
          </Link>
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
