import { Link, Navigate, useLocation } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'

export function LoginPage() {
  const { user, logIn } = useAuth()
  const { state } = useLocation()

  // Also right after logging in
  if (user) return <Navigate to={state?.from ?? '/account'} replace />

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">Log in</h1>

      <Form onSubmit={logIn} submitLabel="Log in">
        {(errors) => (
          <>
            <TextField label="Email" name="email" type="email" autoComplete="email" errors={errors.email} />
            <TextField
              label="Password"
              name="password"
              type="password"
              autoComplete="current-password"
              errors={errors.password}
            />
          </>
        )}
      </Form>

      <p className="mt-6">
        New here?{' '}
        <Link to="/register" state={state} className="font-medium underline">
          Create an account
        </Link>
      </p>
    </div>
  )
}
