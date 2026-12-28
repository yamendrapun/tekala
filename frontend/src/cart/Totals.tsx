import { yen } from '../products/price'
import { useText } from '../text/locale'

type Props = {
  totals: { subtotal: number; shipping_fee: number; total: number; tax: number }
}

/** For the cart, the checkout and an order */
export function Totals({ totals }: Props) {
  const text = useText()

  return (
    <dl className="grid grid-cols-[1fr_auto] gap-y-2">
      <dt>{text.subtotal}</dt>
      <dd className="text-right">{yen(totals.subtotal)}</dd>
      <dt>{text.shipping}</dt>
      <dd className="text-right">{totals.shipping_fee === 0 ? text.free : yen(totals.shipping_fee)}</dd>
      <dt className="mt-2 border-t border-stone-300 pt-4 text-lg font-semibold">{text.total}</dt>
      <dd className="mt-2 border-t border-stone-300 pt-4 text-right text-lg font-semibold">{yen(totals.total)}</dd>
      <dt className="text-sm text-stone-600">{text.taxInTotal}</dt>
      <dd className="text-right text-sm text-stone-600">{yen(totals.tax)}</dd>
    </dl>
  )
}
