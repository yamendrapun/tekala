import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { nameIn } from '../../admin/nameIn'
import type { Overview } from '../../admin/types'
import { LoadError } from '../../components/LoadError'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { yen } from '../../products/price'
import { useLocale, useText } from '../../text/locale'

export function OverviewPage() {
  const text = useText()
  const overview = useApi<{ data: Overview }>('/admin/overview', { alwaysFresh: true })
  usePageTitle(text.overview)

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.overview}</h1>

      {overview.isPending ? (
        <p role="status">{text.loading}</p>
      ) : overview.isError ? (
        <LoadError error={overview.error} onRetry={overview.refetch} />
      ) : (
        <Numbers overview={overview.data.data} />
      )}
    </>
  )
}

function Numbers({ overview: { sales, orders_to_ship, low_stock } }: { overview: Overview }) {
  const text = useText()
  const locale = useLocale()

  return (
    <>
      <dl className="grid gap-4 sm:grid-cols-3">
        <Card label={text.salesToday} value={yen(sales.today.total)}>
          {text.ordersCount(sales.today.orders)}
        </Card>
        <Card label={text.sales30Days} value={yen(sales.last_30_days.total)}>
          {text.ordersCount(sales.last_30_days.orders)}
        </Card>
        <Card label={text.ordersToShip} value={String(orders_to_ship)}>
          <Link to="/admin/orders?status=paid" className="underline">
            {text.seeOrders}
          </Link>
        </Card>
      </dl>

      <section className="mt-10">
        <h2 className="mb-3 text-xl font-bold">{text.lowStock}</h2>
        {low_stock.length === 0 ? (
          <p>{text.enoughStock}</p>
        ) : (
          <ul className="divide-y divide-stone-200 rounded-lg border border-stone-200 bg-white px-5">
            {low_stock.map((craft) => (
              <li key={craft.id} className="flex justify-between gap-4 py-3">
                <Link to={`/admin/crafts/${craft.id}/stock`} className="underline">
                  {nameIn(locale, craft)}
                </Link>
                <span className={craft.stock === 0 ? 'font-semibold text-red-800' : ''}>
                  {craft.stock === 0 ? text.soldOut : text.onlyLeft(craft.stock)}
                </span>
              </li>
            ))}
          </ul>
        )}
      </section>
    </>
  )
}

function Card({ label, value, children }: { label: string; value: string; children: ReactNode }) {
  return (
    <div className="rounded-lg border border-stone-200 bg-white p-5">
      <dt className="text-sm text-stone-600">{label}</dt>
      <dd>
        <p className="mt-1 text-3xl font-bold">{value}</p>
        <p className="mt-1 text-sm text-stone-700">{children}</p>
      </dd>
    </div>
  )
}
