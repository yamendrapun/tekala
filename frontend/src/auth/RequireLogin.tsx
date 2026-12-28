import { Navigate, Outlet, useLocation } from 'react-router'
import { useText } from '../text/locale'
import { useAuth } from './auth-context'

/** Sends visitors to the login page, and back again afterwards. The API still checks every request. */
export function RequireLogin() {
  const { user, isLoading } = useAuth()
  const text = useText()
  const { pathname, search } = useLocation()

  if (isLoading) return <p role="status">{text.loading}</p>
  if (user === null) return <Navigate to="/login" state={{ from: pathname + search }} replace />

  return <Outlet />
}
