import { Link } from 'react-router'
import { LoadError } from '../components/LoadError'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { shopAddress } from '../products/filters'
import { ProductGrid } from '../products/ProductGrid'
import type { Page, Product } from '../products/types'
import { useText } from '../text/locale'

export function HomePage() {
  const text = useText()
  const products = useApi<Page<Product>>('/products?per_page=4')
  usePageTitle()

  return (
    <>
      <section className="grid overflow-hidden rounded-2xl border border-stone-200 bg-white md:grid-cols-2">
        <div className="px-6 py-10 sm:p-12 lg:py-20">
          <h1 className="text-4xl leading-tight font-bold sm:text-5xl sm:leading-tight">{text.heroTitle}</h1>
          <p className="mt-4 max-w-md text-lg text-stone-700">{text.heroText}</p>
          <Link
            to="/products"
            className="mt-8 inline-block rounded-lg bg-orange-900 px-6 py-3 font-semibold text-white hover:bg-orange-800"
          >
            {text.seeCrafts}
          </Link>
        </div>
        <div className="grid min-h-32 grid-cols-2" aria-hidden>
          <div className="pattern-nepal" />
          <div className="pattern-japan" />
        </div>
      </section>

      <section className="mt-14">
        <h2 className="mb-6 text-2xl font-bold">{text.newCrafts}</h2>
        {products.isError ? (
          <LoadError error={products.error} onRetry={products.refetch} />
        ) : (
          <ProductGrid products={products.data?.data} size={4} className="grid-cols-2 lg:grid-cols-4" />
        )}
      </section>

      <section className="mt-14 grid gap-4 sm:grid-cols-2 sm:gap-6">
        <CountryLink to={shopAddress({ origin: 'nepal' })} pattern="pattern-nepal" label={text.fromNepal} />
        <CountryLink to={shopAddress({ origin: 'japan' })} pattern="pattern-japan" label={text.fromJapan} />
      </section>
    </>
  )
}

function CountryLink({ to, pattern, label }: { to: string; pattern: string; label: string }) {
  return (
    <Link to={to} className={`group flex h-44 items-end rounded-2xl p-4 ${pattern}`}>
      <span className="rounded-lg bg-white px-4 py-2 font-display text-xl font-bold group-hover:underline">{label}</span>
    </Link>
  )
}
