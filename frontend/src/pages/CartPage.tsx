import { Link } from 'react-router'
import { useCart } from '../cart/cart'
import { CartLine } from '../cart/CartLine'
import { Totals } from '../cart/Totals'
import { useQuote, type Quote } from '../cart/useQuote'
import { LoadError } from '../components/LoadError'
import { usePageTitle } from '../lib/usePageTitle'
import { shopAddress } from '../products/filters'
import { yen } from '../products/price'
import { useText } from '../text/locale'

export function CartPage() {
  const text = useText()
  const items = useCart()
  const quote = useQuote()
  usePageTitle(text.yourCart)

  return (
    <>
      <h1 className="text-3xl font-bold">{text.yourCart}</h1>

      <div className="mt-6">
        {items.length === 0 ? (
          <>
            <p>{text.cartIsEmpty}</p>
            <Link to={shopAddress({})} className="button-main mt-6 inline-block">
              {text.seeCrafts}
            </Link>
          </>
        ) : quote.isPending ? (
          <p role="status">{text.loading}</p>
        ) : quote.isError ? (
          <LoadError error={quote.error} onRetry={quote.refetch} />
        ) : (
          <Cart quote={quote.data.data} isOld={quote.isPlaceholderData} />
        )}
      </div>
    </>
  )
}

/** isOld: the cart has just changed, and the new prices are on their way. */
function Cart({ quote, isOld }: { quote: Quote; isOld: boolean }) {
  const text = useText()
  const cart = useCart()
  const missing = quote.free_shipping_from - quote.subtotal

  return (
    <div className="grid items-start gap-8 lg:grid-cols-[1fr_22rem] lg:gap-12">
      <ul className="divide-y divide-stone-200 border-y border-stone-200">
        {quote.items.map((item) => {
          const inCart = cart.find((other) => other.product_id === item.product_id)
          return inCart && <CartLine key={item.product_id} item={item} quantity={inCart.quantity} />
        })}
      </ul>

      <section aria-label={text.total} aria-busy={isOld} className="rounded-lg border border-stone-200 bg-white p-5">
        <div className={isOld ? 'opacity-50' : ''}>
          <Totals totals={quote} />
          {missing > 0 && <p className="mt-4 text-sm">{text.missingForFreeShipping(yen(missing))}</p>}
        </div>

        {quote.can_order || isOld ? (
          <Link to="/checkout" className="button-main mt-5 block">
            {text.toCheckout}
          </Link>
        ) : (
          <p role="alert" className="mt-5 font-medium text-red-800">
            {text.cartHasProblem}
          </p>
        )}
      </section>
    </div>
  )
}
