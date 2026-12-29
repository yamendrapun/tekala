import type { FormEvent } from 'react'
import { useNavigate, useSearchParams } from 'react-router'
import type { AdminOrderSummary } from '../../admin/types'
import { LoadError } from '../../components/LoadError'
import { Pagination } from '../../components/Pagination'
import { Tabs } from '../../components/Tabs'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { withQuery } from '../../lib/withQuery'
import { OrderRow } from '../../orders/OrderRow'
import type { Page } from '../../products/types'
import { useText } from '../../text/locale'

const STATUSES = ['paid', 'pending', 'shipped', 'cancelled'] as const

export function AdminOrdersPage() {
  const text = useText()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const status = params.get('status')
  const search = params.get('search')
  const page = params.get('page')
  const orders = useApi<Page<AdminOrderSummary>>(withQuery('/admin/orders', { status, search, page }), {
    keepPrevious: true,
    alwaysFresh: true,
  })
  usePageTitle(text.orders)

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const words = String(new FormData(event.currentTarget).get('search')).trim()
    navigate(withQuery('/admin/orders', { status, search: words }))
  }

  const tabs = [null, ...STATUSES].map((name) => ({
    to: withQuery('/admin/orders', { status: name, search }),
    label: name ? text.shortStatus[name] : text.all,
    isCurrent: name === status,
  }))

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.orders}</h1>

      {/* The key shows the right words after the back button */}
      <form key={search} onSubmit={submit} className="mb-4 flex max-w-md">
        <input
          type="search"
          name="search"
          aria-label={text.searchOrders}
          placeholder={text.searchOrders}
          defaultValue={search ?? ''}
          maxLength={100}
          className="w-full min-w-0 rounded-l-lg border border-stone-400 bg-white px-3 py-2.5 placeholder:text-stone-500"
        />
        <button type="submit" className="shrink-0 rounded-r-lg border border-l-0 border-stone-400 bg-stone-100 px-4 hover:bg-stone-200">
          {text.search}
        </button>
      </form>
      <Tabs label={text.orders} tabs={tabs} />

      <div className="mt-6">
        {orders.isPending ? (
          <p role="status">{text.loading}</p>
        ) : orders.isError ? (
          <LoadError error={orders.error} onRetry={orders.refetch} />
        ) : (
          <>
            <p role="status" className="mb-4">
              {text.ordersCount(orders.data.meta.total)}
            </p>
            <ul className="space-y-4">
              {orders.data.data.map((order) => (
                <OrderRow
                  key={order.number}
                  order={order}
                  to={`/admin/orders/${order.number}`}
                  highlight="paid"
                  customer={order.customer?.email ?? text.deletedAccount}
                />
              ))}
            </ul>
            <Pagination
              current={orders.data.meta.current_page}
              last={orders.data.meta.last_page}
              addressOf={(page) => withQuery('/admin/orders', { status, search, page })}
            />
          </>
        )}
      </div>
    </>
  )
}
