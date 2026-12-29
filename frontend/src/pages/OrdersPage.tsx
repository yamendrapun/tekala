import { Link, useSearchParams } from 'react-router'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { withQuery } from '../lib/withQuery'
import { OrderRow } from '../orders/OrderRow'
import type { OrderSummary } from '../orders/types'
import { shopAddress } from '../products/filters'
import type { Page } from '../products/types'
import { useText } from '../text/locale'

const addressOf = (page: number | string | null) => withQuery('/orders', { page })

export function OrdersPage() {
  const text = useText()
  const [params] = useSearchParams()
  const orders = useApi<Page<OrderSummary>>(addressOf(params.get('page')), { keepPrevious: true, alwaysFresh: true })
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
              <OrderRow key={order.number} order={order} to={`/orders/${order.number}`} highlight="pending" />
            ))}
          </ul>
          <Pagination current={orders.data.meta.current_page} last={orders.data.meta.last_page} addressOf={addressOf} />
        </>
      )}
    </>
  )
}
