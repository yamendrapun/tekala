import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

/** Shown in place of a page that has a bug. Loading it again often helps, for example after an update. */
export function ErrorPage() {
  const text = useText()
  usePageTitle(text.pageBroken)

  return (
    <div role="alert">
      <h1 className="text-3xl font-bold">{text.pageBroken}</h1>
      <button type="button" onClick={() => location.reload()} className="button-main mt-6">
        {text.tryAgain}
      </button>
    </div>
  )
}
