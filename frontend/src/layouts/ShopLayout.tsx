import { useMutation } from '@tanstack/react-query'
import { useEffect, useRef, useState, type FormEvent } from 'react'
import { Link, NavLink, Outlet, ScrollRestoration, useLocation, useNavigate, useSearchParams } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { useCart } from '../cart/cart'
import { shopAddress } from '../products/filters'
import { setLocale, useLocale, useText } from '../text/locale'

export function ShopLayout() {
  const text = useText()
  const content = useFocusOnNewPage()

  return (
    <div className="flex min-h-screen flex-col bg-stone-50 text-stone-900">
      <a href="#content" className="sr-only bg-white focus:not-sr-only focus:p-4">
        {text.skipToContent}
      </a>
      <Header />

      <main
        ref={content}
        id="content"
        tabIndex={-1}
        className="mx-auto w-full max-w-6xl flex-1 px-4 py-8 outline-none sm:py-10"
      >
        <Outlet />
      </main>

      <footer className="mt-10 border-t border-stone-200 bg-white">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 px-4 py-4 text-sm text-stone-600">
          <p className="py-2">{text.demoNote}</p>
          <Link to="/photo-credits" className="py-2 underline">
            {text.photoCredits}
          </Link>
        </div>
      </footer>
      <ScrollRestoration />
    </div>
  )
}

/**
 * A browser starts at the top of a new page, but here only a part of the page changes. Without this,
 * the keyboard would stay at the old link, and a screen reader would say nothing.
 */
function useFocusOnNewPage() {
  const content = useRef<HTMLElement>(null)
  const { pathname } = useLocation()
  const [params] = useSearchParams()
  // A filter or a tab changes only the list, and the keyboard should stay there
  const page = `${pathname} ${params.get('page') ?? 1}`
  const lastPage = useRef(page)

  useEffect(() => {
    if (lastPage.current === page) return
    lastPage.current = page
    // ScrollRestoration takes care of the scrolling
    content.current?.focus({ preventScroll: true })
  }, [page])

  return content
}

function Header() {
  const text = useText()
  const location = useLocation()
  // Remembers where the menu was opened. This closes it on the next page.
  const [openedAt, setOpenedAt] = useState<string | null>(null)
  const isOpen = openedAt === location.key

  return (
    <header className="border-b border-stone-200 bg-white">
      <div className="mx-auto max-w-6xl px-4 py-2 lg:flex lg:items-center lg:gap-6">
        <div className="flex items-center justify-between lg:contents">
          <Link to="/" className="mr-auto py-2 font-display text-2xl font-bold text-orange-900">
            Tekala
          </Link>
          <CartLink />
          <button
            type="button"
            aria-expanded={isOpen}
            aria-controls="menu"
            onClick={() => setOpenedAt(isOpen ? null : location.key)}
            className="-mr-2 px-3 py-3 font-medium lg:hidden"
          >
            {text.menu}
          </button>
        </div>

        <div id="menu" className={`pb-3 lg:flex lg:min-w-0 lg:flex-1 lg:items-center lg:gap-4 lg:pb-0 ${isOpen ? '' : 'hidden'}`}>
          <ShopLinks />
          <SearchBox />
          <LanguageSwitch />
          <AccountLinks />
        </div>
      </div>
    </header>
  )
}

function CartLink() {
  const text = useText()
  const count = useCart().reduce((sum, item) => sum + item.quantity, 0)

  // Always visible: next to the menu button on a phone, at the end on a wide screen
  return (
    <Link to="/cart" className="px-3 py-3 font-medium whitespace-nowrap hover:underline lg:order-last lg:-mr-2 lg:px-2">
      {text.cart(count)}
    </Link>
  )
}

const menuLink = 'block py-3 whitespace-nowrap hover:underline aria-[current=page]:font-semibold aria-[current=page]:text-orange-900 lg:px-2'

function ShopLinks() {
  const text = useText()
  const { pathname } = useLocation()
  const [params] = useSearchParams()
  const origin = params.get('origin')

  const links = [
    { origin: null, label: text.shop },
    { origin: 'nepal', label: text.nepal },
    { origin: 'japan', label: text.japan },
  ]

  return (
    <nav aria-label={text.shop}>
      <ul className="lg:flex">
        {links.map((link) => (
          <li key={link.label}>
            <Link
              to={shopAddress({ origin: link.origin ?? undefined })}
              aria-current={pathname === '/products' && origin === link.origin ? 'page' : undefined}
              className={menuLink}
            >
              {link.label}
            </Link>
          </li>
        ))}
        <li>
          <NavLink to="/vote" className={menuLink}>
            {text.vote}
          </NavLink>
        </li>
      </ul>
    </nav>
  )
}

function SearchBox() {
  const text = useText()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const search = params.get('search') ?? ''

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    navigate(shopAddress({ search: String(new FormData(event.currentTarget).get('search')).trim() }))
  }

  return (
    // The key shows the right words after the back button
    <form key={search} role="search" onSubmit={submit} className="my-2 flex min-w-0 lg:my-0 lg:ml-auto">
      <input
        type="search"
        name="search"
        aria-label={text.searchLabel}
        defaultValue={search}
        maxLength={100}
        className="w-full min-w-0 rounded-l-lg border border-stone-400 bg-white px-3 py-2 lg:w-36 xl:w-44"
      />
      <button type="submit" className="shrink-0 rounded-r-lg border border-l-0 border-stone-400 bg-stone-100 px-3 hover:bg-stone-200">
        {text.search}
      </button>
    </form>
  )
}

function LanguageSwitch() {
  const text = useText()
  const locale = useLocale()

  return (
    <div role="group" aria-label={text.language} className="flex">
      {(['en', 'ja'] as const).map((language) => (
        <button
          key={language}
          type="button"
          lang={language}
          aria-pressed={locale === language}
          onClick={() => setLocale(language)}
          className="py-3 pr-4 whitespace-nowrap text-stone-600 hover:underline aria-pressed:font-semibold aria-pressed:text-stone-900 lg:px-1.5"
        >
          {language === 'en' ? 'English' : '日本語'}
        </button>
      ))}
    </div>
  )
}

function AccountLinks() {
  const text = useText()
  const { user, isLoading, logOut } = useAuth()
  const { mutate, isPending, isError } = useMutation({ mutationFn: logOut })

  // Shows nothing at first, instead of "Log in" for a moment
  if (isLoading) return null

  if (user === null) {
    return (
      <Link to="/login" className={menuLink}>
        {text.logIn}
      </Link>
    )
  }

  return (
    <div className="lg:flex lg:items-center">
      {isError && <p role="alert">{text.pleaseTryAgain}</p>}
      {user.is_admin && (
        <Link to="/admin" className={menuLink}>
          {text.admin}
        </Link>
      )}
      <Link to="/account" className={menuLink}>
        {text.myAccount}
      </Link>
      <button type="button" onClick={() => mutate()} disabled={isPending} className={menuLink}>
        {text.logOut}
      </button>
    </div>
  )
}
