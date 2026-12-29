import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { Link, useParams, useSearchParams } from 'react-router'
import { ConfirmButton } from '../components/ConfirmButton'
import { ErrorNote } from '../components/ErrorNote'
import { LoadError } from '../components/LoadError'
import { api, ApiError } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { OrderContents } from '../orders/OrderContents'
import { leaveTo, paymentPage } from '../orders/payment'
import type { Order } from '../orders/types'
import { useLocale, useText } from '../text/locale'
import { NotFoundPage } from './NotFoundPage'

const ASK_EVERY = 2_000
const STOP_ASKING_AFTER = 30_000

export function OrderPage() {
  const text = useText()
  const { number = '' } = useParams()
  const isBackFromPayment = useSearchParams()[0].get('payment') === 'done'
  const [isWaiting, setIsWaiting] = useState(isBackFromPayment)
  usePageTitle(text.order(number))

  useEffect(() => {
    const timer = setTimeout(() => setIsWaiting(false), STOP_ASKING_AFTER)
    return () => clearTimeout(timer)
  }, [])

  // The address of this page proves nothing. Only Stripe's message to the API makes an order paid,
  // and it can arrive a little later than the customer.
  const order = useApi<{ data: Order }>(`/orders/${encodeURIComponent(number)}`, {
    refetchInterval: ({ data }) => (isWaiting && data?.data.status === 'pending' ? ASK_EVERY : false),
    alwaysFresh: true,
  })

  if (order.isPending) return <p role="status">{text.loading}</p>
  if (order.error instanceof ApiError && order.error.status === 404) return <NotFoundPage />
  if (order.isError) return <LoadError error={order.error} onRetry={order.refetch} />

  return <Details order={order.data.data} isBackFromPayment={isBackFromPayment} isWaiting={isWaiting} />
}

type Props = { order: Order; isBackFromPayment: boolean; isWaiting: boolean }

function Details({ order, isBackFromPayment, isWaiting }: Props) {
  const text = useText()

  return (
    <div className="mx-auto max-w-2xl">
      <p className="text-stone-700">
        <Link to="/orders" className="underline">
          {text.myOrders}
        </Link>
        <span aria-hidden className="mx-2">
          /
        </span>
        {text.order(order.number)}
      </p>

      {/* Read out when the payment arrives */}
      <div role="status">
        {order.status === 'pending' ? (
          <>
            <h1 className="mt-1 text-3xl font-bold">{isBackFromPayment ? text.checkingPayment : text.waitingForPayment}</h1>
            {isBackFromPayment && <p className="mt-3">{isWaiting ? text.oneMoment : text.paymentIsLate}</p>}
          </>
        ) : (
          <>
            <h1 className="mt-1 text-3xl font-bold">{text.orderStatus[order.status]}</h1>
            {order.status === 'paid' && <p className="mt-3">{text.paidNote}</p>}
            {order.refunded_at && <p className="mt-3">{text.refundedNote}</p>}
          </>
        )}
      </div>

      {order.status === 'pending' && !isBackFromPayment && <PayNow order={order} />}

      <OrderContents order={order} title={text.yourOrder} />
    </div>
  )
}

function PayNow({ order }: { order: Order }) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()
  const payment = useMutation({ mutationFn: () => paymentPage(order.number), onSuccess: leaveTo })

  async function cancel() {
    try {
      await api(`/orders/${order.number}/cancel`, { method: 'POST' })
    } finally {
      // Also when it failed: the order may just have been paid. The crafts are back in the shop, too.
      await queryClient.invalidateQueries()
    }
  }

  const until = new Date(order.expires_at).toLocaleTimeString(locale, { hour: 'numeric', minute: '2-digit' })

  return (
    <div className="mt-3 space-y-4">
      <p>{text.keptUntil(until)}</p>
      <p className="text-sm text-stone-700">{text.testCard}</p>
      {payment.isError && <ErrorNote error={payment.error} />}
      <button
        type="button"
        aria-disabled={payment.isPending}
        onClick={() => !payment.isPending && payment.mutate()}
        className="button-main w-full sm:w-auto sm:px-10"
      >
        {payment.isPending ? text.pleaseWait : text.payNow}
      </button>
      <ConfirmButton
        label={text.cancelOrder}
        question={text.reallyCancelOrder}
        yes={text.yesCancel}
        onConfirm={cancel}
      />
    </div>
  )
}
