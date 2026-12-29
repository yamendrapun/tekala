import { useLocale, useText } from '../text/locale'
import type { Review } from './types'

export function ReviewText({ review }: { review: Review }) {
  const text = useText()
  const date = new Date(review.created_at).toLocaleDateString(useLocale(), { dateStyle: 'medium' })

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
        <time dateTime={review.created_at}>{date}</time>
      </p>
    </>
  )
}
