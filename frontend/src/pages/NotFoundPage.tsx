import { Link } from 'react-router'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function NotFoundPage() {
  const text = useText()
  usePageTitle(text.notFound)

  return (
    <>
      <h1 className="text-3xl font-bold">{text.notFound}</h1>
      <Link to="/" className="mt-4 inline-block underline">
        {text.toHome}
      </Link>
    </>
  )
}
