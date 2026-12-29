import { Time } from '../components/Time'
import { useText } from '../text/locale'
import type { Review } from './types'

export function ReviewText({ review }: { review: Omit<Review, 'is_mine'> }) {
  const text = useText()

  return (
    <>
      <p>
        <span className="sr-only">{text.stars(review.rating)}</span>
        <span aria-hidden className="text-amber-600">
          {'★'.repeat(review.rating)}
          <span className="text-stone-400">{'☆'.repeat(5 - review.rating)}</span>
        </span>
      </p>
      {review.comment && <p className="mt-1 max-w-prose leading-relaxed whitespace-pre-line wrap-anywhere">{review.comment}</p>}
      <p className="mt-1 text-sm text-stone-600">
        {review.author && `${review.author} · `}
        <Time value={review.created_at} />
      </p>
    </>
  )
}
