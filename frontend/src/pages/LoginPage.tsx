import { Link, Navigate, useLocation } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { DemoLogin } from '../auth/DemoLogin'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function LoginPage() {
  const { user, logIn } = useAuth()
  const { state } = useLocation()
  const text = useText()
  usePageTitle(text.logIn)

  // Also right after logging in
  if (user) return <Navigate to={state?.from ?? '/account'} replace />

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">{text.logIn}</h1>

      {state?.hasNewPassword && (
        <p role="status" className="mb-5">
          {text.passwordChanged}
        </p>
      )}

      <DemoLogin />

      <Form onSubmit={logIn} submitLabel={text.logIn}>
        {(errors) => (
          <>
            <TextField label={text.email} name="email" type="email" autoComplete="email" errors={errors.email} />
            <TextField
              label={text.password}
              name="password"
              type="password"
              autoComplete="current-password"
              errors={errors.password}
            />
          </>
        )}
      </Form>

      <p className="mt-6">
        <Link to="/forgot-password" className="font-medium underline">
          {text.forgotPassword}
        </Link>
      </p>
      <p className="mt-3">
        {text.newHere}{' '}
        <Link to="/register" state={state} className="font-medium underline">
          {text.createAnAccount}
        </Link>
      </p>
    </div>
  )
}
