import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, Navigate, useNavigate } from 'react-router'
import { clearCart, useCart } from '../cart/cart'
import { Totals } from '../cart/Totals'
import { useQuote, type Quote } from '../cart/useQuote'
import { ErrorNote } from '../components/ErrorNote'
import { LoadError } from '../components/LoadError'
import { api } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { AddressForm } from '../orders/AddressForm'
import { AddressText } from '../orders/AddressText'
import { leaveTo, paymentPage } from '../orders/payment'
import type { Address, Order } from '../orders/types'
import { useText } from '../text/locale'

export function CheckoutPage() {
  const text = useText()
  const cart = useCart()
  const quote = useQuote()
  const addresses = useApi<{ data: Address[] }>('/addresses')
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  usePageTitle(text.checkout)

  const order = useMutation({
    mutationFn: async ({ quote, addressId }: { quote: Quote; addressId: number }) => {
      const { data } = await api<{ data: Order }>('/orders', {
        method: 'POST',
        body: {
          items: quote.items.map(({ product_id, quantity }) => ({ product_id, quantity })),
          address_id: addressId,
          // The API refuses the order when this is no longer right
          total: quote.total,
        },
      })
      // The order is safe now. If the payment page doesn't open, the order page has a button to try again.
      const url = await paymentPage(data.number).catch(() => null)

      // First to the order, so that the back button of the payment page leads there
      await navigate(`/orders/${data.number}`, { replace: true })
      clearCart()
      queryClient.invalidateQueries()
      if (url !== null) leaveTo(url)
    },
    // Shows the new price or the craft that has sold out
    onError: () => queryClient.invalidateQueries({ queryKey: ['cart-quote'] }),
  })

  if (cart.length === 0) {
    // The cart is also empty for a moment after ordering, on the way to the order
    const isOrdered = order.isPending || order.isSuccess
    return isOrdered ? <p role="status">{text.pleaseWait}</p> : <Navigate to="/cart" replace />
  }

  return (
    <>
      <h1 className="text-3xl font-bold">{text.checkout}</h1>

      <div className="mt-6">
        {quote.isError || addresses.isError ? (
          <LoadError
            error={(quote.error ?? addresses.error)!}
            onRetry={() => {
              quote.refetch()
              addresses.refetch()
            }}
          />
        ) : quote.isPending || addresses.isPending ? (
          <p role="status">{text.loading}</p>
        ) : (
          <Checkout
            quote={quote.data.data}
            isOld={quote.isPlaceholderData}
            addresses={addresses.data.data}
            isOrdering={order.isPending}
            error={order.error}
            onOrder={(addressId) => order.mutate({ quote: quote.data.data, addressId })}
          />
        )}
      </div>
    </>
  )
}

type CheckoutProps = {
  quote: Quote
  isOld: boolean
  addresses: Address[]
  isOrdering: boolean
  error: Error | null
  onOrder: (addressId: number) => void
}

function Checkout({ quote, isOld, addresses, isOrdering, error, onOrder }: CheckoutProps) {
  const text = useText()
  const [chosen, setChosen] = useState<number | 'new'>(addresses.at(-1)?.id ?? 'new')

  const canOrder = quote.can_order && !isOld && !isOrdering

  return (
    <div className="grid items-start gap-8 lg:grid-cols-[1fr_22rem] lg:gap-12">
      <section>
        <h2 className="mb-4 text-xl font-bold">{text.whereTo}</h2>

        {addresses.length > 0 && (
          <fieldset className="mb-6 space-y-3">
            <legend className="sr-only">{text.whereTo}</legend>
            {addresses.map((address) => (
              <Choice key={address.id} isChosen={chosen === address.id} onChoose={() => setChosen(address.id)}>
                <AddressText address={address} />
              </Choice>
            ))}
            <Choice isChosen={chosen === 'new'} onChoose={() => setChosen('new')}>
              {text.newAddress}
            </Choice>
          </fieldset>
        )}

        {chosen === 'new' && <AddressForm onSaved={(address) => setChosen(address.id)} />}
      </section>

      <section className="rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-4 text-xl font-bold">{text.yourOrder}</h2>
        <ul className="mb-4 space-y-1 border-b border-stone-300 pb-4">
          {quote.items.map((item) => (
            <li key={item.product_id}>
              {item.quantity} × {item.product?.name ?? text.unavailable}
            </li>
          ))}
        </ul>
        <Totals totals={quote} />

        <div className="mt-5 space-y-3">
          {error && <ErrorNote error={error} />}
          {!quote.can_order && (
            <p className="font-medium text-red-800">
              {text.cartHasProblem}{' '}
              <Link to="/cart" className="underline">
                {text.toCart}
              </Link>
            </p>
          )}
          <button
            type="button"
            aria-disabled={!canOrder || chosen === 'new'}
            aria-describedby="order-note"
            onClick={() => canOrder && chosen !== 'new' && onOrder(chosen)}
            className="button-main w-full"
          >
            {isOrdering ? text.pleaseWait : text.orderAndPay}
          </button>
          <div id="order-note" className="space-y-2 text-sm text-stone-700">
            {chosen === 'new' && <p>{text.addressFirst}</p>}
            <p>{text.keptFor30Minutes}</p>
            <p>{text.testCard}</p>
          </div>
        </div>
      </section>
    </div>
  )
}

type ChoiceProps = { isChosen: boolean; onChoose: () => void; children: React.ReactNode }

function Choice({ isChosen, onChoose, children }: ChoiceProps) {
  return (
    <label className="flex cursor-pointer gap-3 rounded-lg border border-stone-300 bg-white p-4 has-checked:border-orange-900">
      <input type="radio" name="address" checked={isChosen} onChange={onChoose} className="mt-1 size-4 shrink-0 accent-orange-900" />
      <span className="min-w-0">{children}</span>
    </label>
  )
}
