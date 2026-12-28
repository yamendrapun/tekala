import { Link, useSearchParams } from 'react-router'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import type { OrderSummary } from '../orders/types'
import { shopAddress } from '../products/filters'
import { yen } from '../products/price'
import type { Page } from '../products/types'
import { useLocale, useText } from '../text/locale'

const addressOf = (page: number | string) => (Number(page) === 1 ? '/orders' : `/orders?page=${encodeURIComponent(page)}`)

export function OrdersPage() {
  const text = useText()
  const [params] = useSearchParams()
  const orders = useApi<Page<OrderSummary>>(addressOf(params.get('page') ?? 1), { keepPrevious: true, alwaysFresh: true })
  usePageTitle(text.myOrders)

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.myOrders}</h1>

      {orders.isPending ? (
        <p role="status">{text.loading}</p>
      ) : orders.isError ? (
        <LoadError error={orders.error} onRetry={orders.refetch} />
      ) : orders.data.data.length === 0 ? (
        <>
          <p>{text.noOrders}</p>
          <Link to={shopAddress({})} className="button-main mt-6 inline-block">
            {text.seeCrafts}
          </Link>
        </>
      ) : (
        <>
          <ul className="space-y-4">
            {orders.data.data.map((order) => (
              <OrderRow key={order.number} order={order} />
            ))}
          </ul>
          <Pagination current={orders.data.meta.current_page} last={orders.data.meta.last_page} addressOf={addressOf} />
        </>
      )}
    </>
  )
}

function OrderRow({ order }: { order: OrderSummary }) {
  const text = useText()
  const date = new Date(order.created_at).toLocaleDateString(useLocale(), { dateStyle: 'medium' })

  return (
    <li className="relative rounded-lg border border-stone-200 bg-white p-5 hover:border-stone-400">
      <div className="flex flex-wrap justify-between gap-x-4 gap-y-1">
        <h2 className="font-sans font-semibold">
          {/* The link covers the whole box, but is read out only as the number */}
          <Link to={`/orders/${order.number}`} className="after:absolute after:inset-0 after:rounded-lg hover:underline">
            {text.order(order.number)}
          </Link>
        </h2>
        <p className={order.status === 'pending' ? 'font-semibold text-orange-900' : 'font-medium'}>
          {text.shortStatus[order.status]}
        </p>
      </div>
      <p className="mt-1 text-sm text-stone-600">
        <time dateTime={order.created_at}>{date}</time> · {yen(order.total)}
      </p>
      <p className="mt-2">{order.items.map((item) => `${item.quantity} × ${item.name}`).join(text.comma)}</p>
    </li>
  )
}
