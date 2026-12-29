import { useState } from 'react'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { FilterPanel } from '../products/FilterPanel'
import { shopAddress, useFilters } from '../products/filters'
import { ProductGrid } from '../products/ProductGrid'
import type { Page, Product } from '../products/types'
import { useText } from '../text/locale'

export function ShopPage() {
  const text = useText()
  const { filters, change } = useFilters()
  const [isFilterOpen, setIsFilterOpen] = useState(false)
  // The old list stays until the new one is there, so that the page doesn't jump
  const products = useApi<Page<Product>>(shopAddress(filters), { keepPrevious: true })

  const { page: _page, sort, search, ...narrowing } = filters
  const countryTitle = { nepal: text.fromNepal, japan: text.fromJapan }[filters.origin ?? '']
  const count = Object.keys(narrowing).length
  const title = search ? text.resultsFor(search) : (countryTitle ?? text.allCrafts)
  usePageTitle(title)

  return (
    <>
      <h1 className="text-3xl font-bold wrap-anywhere sm:text-4xl">{title}</h1>

      <div className="mt-8 gap-10 lg:grid lg:grid-cols-[14rem_1fr]">
        <aside>
          <button
            type="button"
            aria-expanded={isFilterOpen}
            aria-controls="filters"
            onClick={() => setIsFilterOpen(!isFilterOpen)}
            className="w-full rounded-lg border border-stone-400 bg-white px-4 py-2.5 font-medium lg:hidden"
          >
            {text.filter}
            {count > 0 && ` (${count})`}
          </button>
          <div id="filters" className={`mt-4 rounded-lg border border-stone-200 bg-white p-5 lg:mt-0 lg:block ${isFilterOpen ? '' : 'hidden'}`}>
            <FilterPanel filters={filters} onChange={change} />
          </div>
        </aside>

        <section className="mt-6 lg:mt-0">
          <h2 className="sr-only">{text.crafts}</h2>
          <div className="mb-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <div className="flex flex-wrap items-center gap-x-4">
              <p role="status">{products.data && text.craftsFound(products.data.meta.total)}</p>
              {(count > 0 || search) && (
                <button type="button" onClick={() => change({ ...CLEARED, sort })} className="py-2 text-sm underline">
                  {text.clearFilters}
                </button>
              )}
            </div>
            <label className="flex items-center gap-2 text-sm">
              {text.sort}
              <select
                value={sort ?? ''}
                onChange={(event) => change({ sort: event.target.value })}
                className="rounded-lg border border-stone-400 bg-white px-3 py-2 text-base"
              >
                <option value="">{text.newest}</option>
                <option value="price">{text.cheapest}</option>
                <option value="-price">{text.mostExpensive}</option>
              </select>
            </label>
          </div>

          {products.isError ? (
            <LoadError error={products.error} onRetry={products.refetch} />
          ) : products.data?.data.length === 0 ? (
            <p className="rounded-lg border border-stone-200 bg-white p-6">{text.nothingFound}</p>
          ) : (
            <div aria-busy={products.isPlaceholderData} className="transition-opacity aria-busy:opacity-50">
              <ProductGrid products={products.data?.data} size={12} className="grid-cols-2 md:grid-cols-3" />
            </div>
          )}

          {products.isSuccess && (
            <Pagination
              current={products.data.meta.current_page}
              last={products.data.meta.last_page}
              addressOf={(page) => shopAddress({ ...filters, page: page === 1 ? undefined : String(page) })}
            />
          )}
        </section>
      </div>
    </>
  )
}

const CLEARED = {
  search: undefined,
  origin: undefined,
  category: undefined,
  min_price: undefined,
  max_price: undefined,
  in_stock: undefined,
}
