import { LoadError } from '../components/LoadError'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

type PhotoCredit = {
  description: string
  title: string
  author: string
  license: string
  license_url: string
  source_url: string
}

export function PhotoCreditsPage() {
  const text = useText()
  usePageTitle(text.photoCredits)
  const credits = useApi<{ data: PhotoCredit[] }>('/photo-credits')

  return (
    <>
      <h1 className="text-3xl font-bold">{text.photoCredits}</h1>
      <p className="mt-4 max-w-prose leading-relaxed">{text.photoCreditsNote}</p>

      <div className="mt-8">
        {credits.isPending ? (
          <p role="status">{text.loading}</p>
        ) : credits.isError ? (
          <LoadError error={credits.error} onRetry={credits.refetch} />
        ) : (
          <ul className="max-w-3xl divide-y divide-stone-200 border-y border-stone-200">
            {credits.data.data.map((photo) => (
              <li key={photo.source_url} className="py-4">
                <p className="font-medium">{photo.description}</p>
                <p className="mt-1 text-sm break-words text-stone-700">
                  <a href={photo.source_url} className="underline">
                    {photo.title}
                  </a>
                  {' · '}
                  {photo.author}
                  {' · '}
                  <a href={photo.license_url} className="underline">
                    {photo.license}
                  </a>
                </p>
              </li>
            ))}
          </ul>
        )}
      </div>
    </>
  )
}
