import { Link } from 'react-router'

export function NotFoundPage() {
  return (
    <>
      <h1 className="text-3xl font-bold">We can't find this page</h1>
      <Link to="/" className="mt-4 inline-block underline">
        Go to the home page
      </Link>
    </>
  )
}
