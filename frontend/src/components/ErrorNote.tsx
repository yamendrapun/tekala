import { ApiError } from '../lib/api'
import { useText } from '../text/locale'

/** Why a button didn't work. The API explains it in the language of the customer. */
export function ErrorNote({ error }: { error: Error }) {
  const text = useText()

  return (
    <p role="alert" className="rounded-lg border border-red-700 bg-red-50 p-3 text-red-800">
      {error instanceof ApiError ? error.message : text.noConnection}
    </p>
  )
}
