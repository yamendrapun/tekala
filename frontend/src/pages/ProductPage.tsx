import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { AddToCart } from '../cart/AddToCart'
import { LoadError } from '../components/LoadError'
import { VoteButton } from '../ideas/VoteButton'
import { ApiError } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { shopAddress } from '../products/filters'
import { yen } from '../products/price'
import { ProductPicture } from '../products/ProductPicture'
import { Stars } from '../products/Stars'
import type { ProductDetail } from '../products/types'
import { Reviews } from '../reviews/Reviews'
import { useText } from '../text/locale'
import { NotFoundPage } from './NotFoundPage'

// From this number on, the customer is told how many are left
const FEW = 3

export function ProductPage() {
  const text = useText()
  const { slug = '' } = useParams()
  const product = useApi<{ data: ProductDetail }>(`/products/${encodeURIComponent(slug)}`, { isPersonal: true })

  if (product.isPending) return <p role="status">{text.loading}</p>
  if (product.error instanceof ApiError && product.error.status === 404) return <NotFoundPage />
  if (product.isError) return <LoadError error={product.error} onRetry={product.refetch} />

  // The key starts again with the first picture on another craft
  return <Details key={slug} product={product.data.data} />
}

function Details({ product }: { product: ProductDetail }) {
  const text = useText()
  usePageTitle(product.name)

  return (
    <>
      <div className="grid gap-8 md:grid-cols-2 lg:gap-14">
        <Gallery product={product} />

        <div>
          <nav aria-label={text.youAreHere} className="text-sm text-stone-700">
            <Link to={shopAddress({ origin: product.origin })} className="underline">
              {text[product.origin]}
            </Link>
            <span aria-hidden className="mx-2">
              /
            </span>
            <Link to={shopAddress({ category: product.category.slug })} className="underline">
              {product.category.name}
            </Link>
          </nav>

          <h1 className="mt-3 mb-2 text-3xl font-bold sm:text-4xl">{product.name}</h1>
          {product.rating !== null && (
            // Not a plain link, because the router would scroll back up
            <Link to="#reviews" className="inline-block py-1 hover:underline">
              <Stars rating={product.rating} count={product.reviews_count} />
            </Link>
          )}

          <p className="mt-5 text-2xl font-semibold">
            {yen(product.price)} <span className="text-base font-normal text-stone-600">{text.taxIncluded}</span>
          </p>
          <p className={`mt-1 ${product.stock <= FEW ? 'font-medium text-orange-900' : 'text-stone-600'}`}>
            {product.stock === 0 ? text.soldOut : product.stock <= FEW ? text.onlyLeft(product.stock) : text.inStock}
          </p>

          <AddToCart product={product} />
          {product.stock === 0 && product.product_idea && (
            <section className="mt-6 max-w-md rounded-lg border border-stone-200 bg-white p-5">
              <h2 className="text-xl font-bold">{text.bringItBack}</h2>
              <p className="mt-1 mb-4 text-stone-700">{text.bringItBackNote}</p>
              <VoteButton idea={product.product_idea} />
            </section>
          )}

          <p className="mt-6 max-w-prose leading-relaxed whitespace-pre-line text-stone-800">{product.description}</p>
        </div>
      </div>

      <Reviews product={product} />
    </>
  )
}

function Gallery({ product }: { product: ProductDetail }) {
  const text = useText()
  const [shown, setShown] = useState(0)

  return (
    <div>
      <ProductPicture picture={product.images[shown] ?? null} origin={product.origin} size="large" />

      {product.images.length > 1 && (
        <ul className="mt-3 grid grid-cols-5 gap-3">
          {product.images.map((picture, index) => (
            <li key={picture.url}>
              <button
                type="button"
                aria-label={text.picture(index + 1)}
                aria-pressed={index === shown}
                onClick={() => setShown(index)}
                className="block w-full rounded-lg aria-pressed:ring-2 aria-pressed:ring-orange-900 aria-pressed:ring-offset-2"
              >
                <ProductPicture picture={{ ...picture, alt: '' }} origin={product.origin} size="small" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
