import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { yen } from '../products/price'
import { ProductPicture } from '../products/ProductPicture'
import { useText } from '../text/locale'
import { MOST_OF_ONE, removeFromCart, setQuantity } from './cart'
import type { QuoteItem } from './useQuote'

type Props = {
  item: QuoteItem
  /** From the cart itself, so that the number changes at once */
  quantity: number
}

export function CartLine({ item, quantity }: Props) {
  const text = useText()
  const { product, problem } = item

  if (product === null) {
    return (
      <li className="flex items-center justify-between gap-4 py-5">
        <p className="font-medium text-red-800">{text.unavailable}</p>
        <RemoveButton productId={item.product_id} name="" />
      </li>
    )
  }

  const most = Math.min(product.stock, MOST_OF_ONE)

  return (
    <li className="flex gap-4 py-5">
      <div className="w-24 shrink-0 sm:w-28">
        <ProductPicture picture={product.image && { ...product.image, alt: '' }} origin={product.origin} size="small" />
      </div>

      <div className="min-w-0 flex-1">
        <div className="flex flex-wrap justify-between gap-x-4">
          <Link to={`/products/${product.slug}`} className="font-medium hover:underline">
            {product.name}
          </Link>
          <p className="font-medium">{yen(product.price * quantity)}</p>
        </div>
        {quantity > 1 && <p className="text-sm text-stone-600">{text.each(yen(product.price))}</p>}

        {problem !== null && (
          <p className="mt-1 font-medium text-red-800">
            {problem === 'sold_out' ? text.soldOut : text.onlyLeft(product.stock)}
          </p>
        )}

        <div className="mt-3 flex flex-wrap items-center gap-x-4">
          {problem !== 'sold_out' && (
            <div className="flex items-center rounded-lg border border-stone-400 bg-white">
              <StepButton
                label={text.oneLess(product.name)}
                isDisabled={quantity <= 1}
                // Goes straight to what is left when the cart has too many
                onClick={() => setQuantity(product.id, Math.min(quantity - 1, most))}
              >
                −
              </StepButton>
              <span role="status" aria-label={text.quantity(quantity)} className="min-w-8 text-center">
                {quantity}
              </span>
              <StepButton
                label={text.oneMore(product.name)}
                isDisabled={quantity >= most}
                onClick={() => setQuantity(product.id, quantity + 1)}
              >
                +
              </StepButton>
            </div>
          )}
          <RemoveButton productId={product.id} name={product.name} />
        </div>
      </div>
    </li>
  )
}

type StepProps = { label: string; isDisabled: boolean; onClick: () => void; children: ReactNode }

function StepButton({ label, isDisabled, onClick, children }: StepProps) {
  return (
    <button
      type="button"
      aria-label={label}
      aria-disabled={isDisabled}
      onClick={() => !isDisabled && onClick()}
      className="size-11 text-xl aria-disabled:text-stone-400"
    >
      {children}
    </button>
  )
}

function RemoveButton({ productId, name }: { productId: number; name: string }) {
  const text = useText()

  return (
    <button
      type="button"
      aria-label={`${text.remove} ${name}`.trim()}
      onClick={() => removeFromCart(productId)}
      className="py-2.5 text-stone-700 underline"
    >
      {text.remove}
    </button>
  )
}
