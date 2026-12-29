import { Link } from 'react-router'
import { Time } from '../components/Time'
import { yen } from '../products/price'
import { useText } from '../text/locale'
import type { OrderSummary } from './types'

type Props = {
  order: OrderSummary
  to: string
  /** The status that somebody has to do something about */
  highlight: OrderSummary['status']
  /** Only the admin needs it */
  customer?: string
}

export function OrderRow({ order, to, highlight, customer }: Props) {
  const text = useText()

  return (
    <li className="relative rounded-lg border border-stone-200 bg-white p-5 hover:border-stone-400">
      <div className="flex flex-wrap justify-between gap-x-4 gap-y-1">
        <h2 className="font-sans font-semibold">
          {/* The link covers the whole box, but is read out only as the number */}
          <Link to={to} className="after:absolute after:inset-0 after:rounded-lg hover:underline">
            {text.order(order.number)}
          </Link>
        </h2>
        <p className={order.status === highlight ? 'font-semibold text-orange-900' : 'font-medium'}>
          {text.shortStatus[order.status]}
        </p>
      </div>
      <p className="mt-1 text-sm wrap-anywhere text-stone-600">
        <Time value={order.created_at} /> · {yen(order.total)}
        {customer && ` · ${customer}`}
      </p>
      <p className="mt-2">{order.items.map((item) => `${item.quantity} × ${item.name}`).join(text.comma)}</p>
    </li>
  )
}
