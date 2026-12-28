import { useSearchParams } from 'react-router'

/** The names are the same as in the API, so an address of the shop can be passed on as it is. */
const NAMES = ['search', 'origin', 'category', 'min_price', 'max_price', 'in_stock', 'sort', 'page'] as const

export type Filters = Partial<Record<(typeof NAMES)[number], string>>

/**
 * The filters live in the address of the page. This way the back button works, and
 * somebody can send the list to a friend.
 */
export function useFilters() {
  const [params, setParams] = useSearchParams()
  const filters: Filters = {}

  for (const name of NAMES) {
    const value = params.get(name)
    if (value) filters[name] = value
  }

  function change(changes: Filters) {
    // Without the page, because page 2 of the old list means nothing in the new one
    setParams(clean({ ...filters, page: undefined, ...changes }), { preventScrollReset: true })
  }

  return { filters, change }
}

/** Leaves out everything that is empty. */
export function clean(filters: Filters): Record<string, string> {
  return Object.fromEntries(Object.entries(filters).filter(([, value]) => value)) as Record<string, string>
}

export function shopAddress(filters: Filters): string {
  const query = new URLSearchParams(clean(filters)).toString()
  return query ? `/products?${query}` : '/products'
}
