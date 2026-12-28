import { useEffect } from 'react'
import { Link, useLocation, useNavigate } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function GoodbyePage() {
  const text = useText()
  const { leave } = useAuth()
  const { state } = useLocation()
  const navigate = useNavigate()
  usePageTitle(text.accountDeleted)

  useEffect(() => {
    if (!state?.isDeleted) return
    leave()
    // Only once, because the browser remembers the state, and somebody may log in again later
    void navigate('/goodbye', { replace: true })
  }, [state, leave, navigate])

  return (
    <>
      <h1 className="text-3xl font-bold">{text.accountDeleted}</h1>
      <p className="mt-4">{text.goodbye}</p>
      <Link to="/" className="mt-4 inline-block underline">
        {text.toHome}
      </Link>
    </>
  )
}
