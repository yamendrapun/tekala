import { Link } from 'react-router'
import { useText } from '../text/locale'

type Props = {
  current: number
  last: number
  addressOf: (page: number) => string
}

export function Pagination({ current, last, addressOf }: Props) {
  const text = useText()

  if (last <= 1) return null

  // The first, the last and the ones around the current page
  const pages = Array.from({ length: last }, (_, index) => index + 1).filter(
    (page) => page === 1 || page === last || Math.abs(page - current) <= 1,
  )
  const box = 'flex min-w-11 justify-center rounded-lg px-3 py-2.5'

  return (
    <nav aria-label={text.pages} className="mt-12">
      <ul className="flex flex-wrap items-center justify-center gap-1">
        {current > 1 && (
          <li>
            <Link to={addressOf(current - 1)} className={`${box} hover:bg-stone-200`}>
              {text.previous}
            </Link>
          </li>
        )}
        {pages.map((page, index) => (
          <li key={page} className="flex items-center">
            {index > 0 && page - pages[index - 1] > 1 && <span className="px-2">…</span>}
            <Link
              to={addressOf(page)}
              aria-label={text.page(page)}
              aria-current={page === current ? 'page' : undefined}
              className={`${box} ${page === current ? 'bg-orange-900 font-semibold text-white' : 'hover:bg-stone-200'}`}
            >
              {page}
            </Link>
          </li>
        ))}
        {current < last && (
          <li>
            <Link to={addressOf(current + 1)} className={`${box} hover:bg-stone-200`}>
              {text.next}
            </Link>
          </li>
        )}
      </ul>
    </nav>
  )
}
