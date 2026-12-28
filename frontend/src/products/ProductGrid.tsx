import { useText } from '../text/locale'
import { ProductCard } from './ProductCard'
import type { Product } from './types'

type Props = {
  /** Undefined while loading */
  products: Product[] | undefined
  /** How many empty places to show while loading */
  size: number
  className: string
}

export function ProductGrid({ products, size, className }: Props) {
  const text = useText()

  if (products === undefined) {
    return (
      <div role="status" className={`grid gap-x-4 gap-y-8 sm:gap-x-6 ${className}`}>
        <span className="sr-only">{text.loading}</span>
        {Array.from({ length: size }, (_, index) => (
          <div key={index} className="motion-safe:animate-pulse">
            <div className="aspect-square rounded-lg bg-stone-200" />
            <div className="mt-3 h-4 w-2/3 rounded bg-stone-200" />
            <div className="mt-2 h-4 w-1/3 rounded bg-stone-200" />
          </div>
        ))}
      </div>
    )
  }

  return (
    <ul className={`grid gap-x-4 gap-y-8 sm:gap-x-6 ${className}`}>
      {products.map((product) => (
        <li key={product.id}>
          <ProductCard product={product} />
        </li>
      ))}
    </ul>
  )
}
