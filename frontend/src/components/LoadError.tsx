import { ApiError } from '../lib/api'
import { useText } from '../text/locale'

type Props = {
  error: Error
  onRetry: () => void
}

export function LoadError({ error, onRetry }: Props) {
  const text = useText()
  // The API explains wrong filters in the language of the customer
  const message = error instanceof ApiError && error.status === 422 ? error.message : text.loadFailed

  return (
    <div role="alert" className="rounded-lg border border-stone-300 bg-white p-6">
      <p>{message}</p>
      <button type="button" onClick={onRetry} className="mt-3 font-medium underline">
        {text.tryAgain}
      </button>
    </div>
  )
}
