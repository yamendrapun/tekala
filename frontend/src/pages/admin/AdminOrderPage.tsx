import { useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import type { AdminOrder } from '../../admin/types'
import { ConfirmButton } from '../../components/ConfirmButton'
import { LoadError } from '../../components/LoadError'
import { Time } from '../../components/Time'
import { api, ApiError } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { OrderContents } from '../../orders/OrderContents'
import { yen } from '../../products/price'
import { useText } from '../../text/locale'
import { NotFoundPage } from '../NotFoundPage'

export function AdminOrderPage() {
  const text = useText()
  const { number = '' } = useParams()
  const order = useApi<{ data: AdminOrder }>(`/admin/orders/${encodeURIComponent(number)}`, { alwaysFresh: true })
  usePageTitle(text.order(number))

  if (order.isPending) return <p role="status">{text.loading}</p>
  if (order.error instanceof ApiError && order.error.status === 404) return <NotFoundPage />
  if (order.isError) return <LoadError error={order.error} onRetry={order.refetch} />

  return <Details order={order.data.data} />
}

function Details({ order }: { order: AdminOrder }) {
  const text = useText()

  const history = [
    { label: text.orderedAt, time: order.created_at },
    { label: text.paidAt, time: order.paid_at },
    { label: text.shippedAt, time: order.shipped_at },
    { label: text.cancelledAt, time: order.cancelled_at },
    { label: text.refundedAt, time: order.refunded_at },
  ]

  return (
    <div className="max-w-2xl">
      <Link to="/admin/orders" className="underline">
        {text.orders}
      </Link>
      <h1 className="mt-1 text-2xl font-bold sm:text-3xl">{text.order(order.number)}</h1>
      <p role="status" className="mt-2 text-lg font-medium">
        {text.shortStatus[order.status]}
      </p>

      <Actions order={order} />

      <section className="mt-8 rounded-lg border border-stone-200 bg-white p-5">
        <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2">
          <dt className="text-stone-600">{text.customer}</dt>
          <dd className="wrap-anywhere">
            {order.customer ? (
              <>
                {order.customer.name}
                <br />
                {order.customer.email}
              </>
            ) : (
              text.deletedAccount
            )}
          </dd>
          {history.map(
            ({ label, time }) =>
              time && (
                <div key={label} className="contents">
                  <dt className="text-stone-600">{label}</dt>
                  <dd>
                    <Time value={time} withHour />
                  </dd>
                </div>
              ),
          )}
        </dl>
      </section>

      <OrderContents order={order} title={text.orderedCrafts} />
    </div>
  )
}

function Actions({ order }: { order: AdminOrder }) {
  const text = useText()
  const queryClient = useQueryClient()

  async function change(action: 'ship' | 'cancel') {
    try {
      await api(`/admin/orders/${order.number}/${action}`, { method: 'POST' })
    } finally {
      // Also when it failed: the customer may have paid or cancelled in the meantime
      await queryClient.invalidateQueries()
    }
  }

  if (order.status !== 'pending' && order.status !== 'paid') return null

  const isPaid = order.status === 'paid'

  return (
    <div className="mt-4 flex flex-wrap items-start gap-x-6 gap-y-2">
      {isPaid && (
        <ConfirmButton
          label={text.markShipped}
          question={text.reallyShip}
          yes={text.yesShipped}
          onConfirm={() => change('ship')}
          isMain
        />
      )}
      <ConfirmButton
        label={isPaid ? text.cancelAndRefund : text.cancelOrder}
        question={isPaid ? text.reallyRefund(yen(order.total)) : text.reallyCancelOrder}
        yes={isPaid ? text.yesRefund : text.yesCancel}
        onConfirm={() => change('cancel')}
      />
    </div>
  )
}
