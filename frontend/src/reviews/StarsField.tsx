import { useId, useState } from 'react'
import { useText } from '../text/locale'

const STARS = [1, 2, 3, 4, 5]

/** Five radio buttons that look like stars, so that they also work with the arrow keys. */
export function StarsField({ defaultValue, errors }: { defaultValue?: number; errors?: string[] }) {
  const text = useText()
  const id = useId()
  const [rating, setRating] = useState(defaultValue ?? 0)

  return (
    <fieldset aria-describedby={errors && id}>
      <legend className="font-medium">{text.yourRating}</legend>
      <div className="mt-1 -ml-1 flex w-fit rounded-lg has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-orange-900">
        {STARS.map((star) => (
          <label
            key={star}
            className={`relative cursor-pointer px-1 text-4xl leading-tight ${star <= rating ? 'text-amber-600' : 'text-stone-400'}`}
          >
            <input
              type="radio"
              name="rating"
              value={star}
              checked={star === rating}
              onChange={() => setRating(star)}
              aria-label={text.stars(star)}
              aria-invalid={errors !== undefined}
              className="absolute inset-0 cursor-pointer opacity-0"
            />
            {/* Not only the colour changes */}
            <span aria-hidden>{star <= rating ? '★' : '☆'}</span>
          </label>
        ))}
      </div>
      {errors && (
        <p id={id} className="mt-1 text-sm text-red-700">
          {errors.join(' ')}
        </p>
      )}
    </fieldset>
  )
}
