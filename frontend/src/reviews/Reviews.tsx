import { useSearchParams } from 'react-router'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { useApi } from '../lib/useApi'
import { Stars } from '../products/Stars'
import type { Page, ProductDetail } from '../products/types'
import { useText } from '../text/locale'
import { MyReview } from './MyReview'
import { ReviewText } from './ReviewText'
import type { Review } from './types'

export function Reviews({ product }: { product: ProductDetail }) {
  const text = useText()
  const [params] = useSearchParams()
  const page = params.get('reviews') ?? '1'
  const reviews = useApi<Page<Review>>(`/products/${product.slug}/reviews?page=${encodeURIComponent(page)}`, {
    keepPrevious: true,
    isPersonal: true,
  })

  return (
    <section id="reviews" className="mt-14 max-w-3xl border-t border-stone-200 pt-10">
      <h2 className="mb-2 text-2xl font-bold">{text.reviews}</h2>
      <Stars rating={product.rating} count={product.reviews_count} />

      <div className="mt-5">
        <MyReview product={product} />
      </div>

      <div className="mt-6">
        {reviews.isPending ? (
          <p role="status">{text.loading}</p>
        ) : reviews.isError ? (
          <LoadError error={reviews.error} onRetry={reviews.refetch} />
        ) : reviews.data.meta.total === 0 ? (
          <p>{text.noReviews}</p>
        ) : (
          <>
            <ul className="divide-y divide-stone-200">
              {/* The customer's own review is already above the list */}
              {reviews.data.data
                .filter((review) => !review.is_mine)
                .map((review) => (
                  <li key={review.id} className="py-5">
                    <ReviewText review={review} />
                  </li>
                ))}
            </ul>
            <Pagination
              current={reviews.data.meta.current_page}
              last={reviews.data.meta.last_page}
              addressOf={(page) => `/products/${product.slug}${page === 1 ? '' : `?reviews=${page}`}#reviews`}
            />
          </>
        )}
      </div>
    </section>
  )
}
