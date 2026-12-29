import { useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router'
import type { AdminReview } from '../../admin/types'
import { ConfirmButton } from '../../components/ConfirmButton'
import { LoadError } from '../../components/LoadError'
import { Pagination } from '../../components/Pagination'
import { Tabs } from '../../components/Tabs'
import { api } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { withQuery } from '../../lib/withQuery'
import type { Page } from '../../products/types'
import { ReviewText } from '../../reviews/ReviewText'
import { useText } from '../../text/locale'

/** The admin can remove a review, but not change what a customer wrote. */
export function AdminReviewsPage() {
  const text = useText()
  const queryClient = useQueryClient()
  const [params] = useSearchParams()
  const rating = params.get('rating')
  const page = params.get('page')
  const reviews = useApi<Page<AdminReview>>(withQuery('/admin/reviews', { rating, page }), {
    keepPrevious: true,
    alwaysFresh: true,
  })
  usePageTitle(text.reviews)

  async function remove(id: number) {
    await api(`/admin/reviews/${id}`, { method: 'DELETE' })
    await queryClient.invalidateQueries()
  }

  const tabs = [null, '5', '4', '3', '2', '1'].map((stars) => ({
    to: withQuery('/admin/reviews', { rating: stars }),
    label: stars ? text.stars(Number(stars)) : text.all,
    isCurrent: stars === rating,
  }))

  return (
    <>
      <h1 className="mb-4 text-3xl font-bold">{text.reviews}</h1>
      <Tabs label={text.reviews} tabs={tabs} />

      <div className="mt-6">
        {reviews.isPending ? (
          <p role="status">{text.loading}</p>
        ) : reviews.isError ? (
          <LoadError error={reviews.error} onRetry={reviews.refetch} />
        ) : reviews.data.data.length === 0 ? (
          <p>{text.noReviews}</p>
        ) : (
          <>
            <ul className="space-y-4">
              {reviews.data.data.map((review) => (
                <li key={review.id} className="rounded-lg border border-stone-200 bg-white p-5">
                  <h2 className="font-sans font-semibold">{review.product.name}</h2>
                  <ReviewText review={{ ...review, author: review.customer?.name ?? null }} />
                  <ConfirmButton
                    label={text.remove}
                    fullLabel={`${text.remove}: ${review.product.name}, ${review.customer?.name}`}
                    question={text.reallyRemoveReview}
                    yes={text.yesDelete}
                    onConfirm={() => remove(review.id)}
                  />
                </li>
              ))}
            </ul>
            <Pagination
              current={reviews.data.meta.current_page}
              last={reviews.data.meta.last_page}
              addressOf={(page) => withQuery('/admin/reviews', { rating, page })}
            />
          </>
        )}
      </div>
    </>
  )
}
