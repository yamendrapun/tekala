import { Link } from 'react-router'
import { useText } from '../text/locale'
import { yen } from './price'
import { ProductPicture } from './ProductPicture'
import { Stars } from './Stars'
import type { Product } from './types'

export function ProductCard({ product }: { product: Product }) {
  const text = useText()
  const isSoldOut = product.stock === 0

  return (
    <article className="group relative">
      <div className={isSoldOut ? 'opacity-60' : ''}>
        <ProductPicture picture={product.image} origin={product.origin} size="small" />
      </div>
      {isSoldOut && (
        <p className="absolute top-2 left-2 rounded-full bg-stone-900 px-3 py-1 text-xs font-medium text-white">
          {text.soldOut}
        </p>
      )}

      <p className="mt-3 text-sm text-stone-600">{text[product.origin]}</p>
      <h3 className="font-medium">
        {/* The link covers the whole card, but is read out only as the name */}
        <Link
          to={`/products/${product.slug}`}
          className="group-hover:underline after:absolute after:inset-0 after:rounded-lg focus-visible:outline-none focus-visible:after:outline-2 focus-visible:after:outline-offset-4 focus-visible:after:outline-orange-900"
        >
          {product.name}
        </Link>
      </h3>
      <Stars rating={product.rating} count={product.reviews_count} />
      <p className="mt-1">{yen(product.price)}</p>
    </article>
  )
}
