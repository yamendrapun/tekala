import { useText } from '../text/locale'

/** Shows nothing until somebody has written a review. */
export function Stars({ rating, count }: { rating: number | null; count: number }) {
  const text = useText()

  if (rating === null) return null

  return (
    <p className="flex items-center gap-1.5 text-sm text-stone-700">
      <span className="sr-only">{text.rating(rating, count)}</span>
      <span aria-hidden className="relative text-stone-300">
        ★★★★★
        <span className="absolute inset-0 overflow-hidden text-amber-600" style={{ width: `${rating * 20}%` }}>
          ★★★★★
        </span>
      </span>
      <span aria-hidden>({count})</span>
    </p>
  )
}
