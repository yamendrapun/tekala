import { Link, Navigate, useLocation } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'

export function RegisterPage() {
  const { user, register } = useAuth()
  const { state } = useLocation()

  if (user) return <Navigate to={state?.from ?? '/account'} replace />

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">Create an account</h1>

      <Form onSubmit={register} submitLabel="Create account">
        {(errors) => (
          <>
            <TextField label="Name" name="name" autoComplete="name" errors={errors.name} />
            <TextField label="Email" name="email" type="email" autoComplete="email" errors={errors.email} />
            <TextField
              label="Password"
              name="password"
              type="password"
              autoComplete="new-password"
              hint="At least 8 characters"
              errors={errors.password}
            />
          </>
        )}
      </Form>

      <p className="mt-6">
        Already have an account?{' '}
        <Link to="/login" state={state} className="font-medium underline">
          Log in
        </Link>
      </p>
    </div>
  )
}
