import { Totals } from '../cart/Totals'
import { yen } from '../products/price'
import { useText } from '../text/locale'
import { AddressText } from './AddressText'
import type { Order } from './types'

/** What was ordered, and where it goes */
export function OrderContents({ order, title }: { order: Order; title: string }) {
  const text = useText()

  return (
    <>
      <section className="mt-8 rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-4 text-xl font-bold">{title}</h2>
        <ul className="mb-4 space-y-2 border-b border-stone-300 pb-4">
          {order.items.map((item, index) => (
            <li key={index} className="flex justify-between gap-4">
              <span>
                {item.quantity} × {item.name}
              </span>
              <span>{yen(item.total)}</span>
            </li>
          ))}
        </ul>
        <Totals totals={order} />
      </section>

      <section className="mt-6 rounded-lg border border-stone-200 bg-white p-5">
        <h2 className="mb-3 text-xl font-bold">{text.sentTo}</h2>
        <AddressText address={order.address} />
      </section>
    </>
  )
}
