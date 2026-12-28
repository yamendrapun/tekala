import { useState } from 'react'
import { Link } from 'react-router'
import type { Product } from '../products/types'
import { useText } from '../text/locale'
import { addToCart, MOST_OF_ONE, useCart } from './cart'

export function AddToCart({ product }: { product: Product }) {
  const text = useText()
  const inCart = useCart().find((item) => item.product_id === product.id)?.quantity ?? 0
  const [wasAdded, setWasAdded] = useState(false)
  const hasAll = inCart >= Math.min(product.stock, MOST_OF_ONE)

  if (product.stock === 0) return null

  function add() {
    if (hasAll) return
    addToCart(product.id)
    setWasAdded(true)
  }

  return (
    <div className="mt-6">
      {/* Not "disabled", so that the button keeps the keyboard focus after the last one */}
      <button type="button" onClick={add} aria-disabled={hasAll} className="button-main w-full sm:w-auto sm:px-10">
        {text.addToCart}
      </button>
      {/* Always there, because screen readers only read out changes */}
      <p role="status" className="mt-3 min-h-6">
        {inCart > 0 && (
          <>
            {hasAll ? text.allInCart : wasAdded ? text.added(inCart) : text.inYourCart(inCart)}{' '}
            <Link to="/cart" className="font-medium underline">
              {text.toCart}
            </Link>
          </>
        )}
      </p>
    </div>
  )
}
