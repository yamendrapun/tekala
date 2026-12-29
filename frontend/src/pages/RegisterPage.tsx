import { Link, Navigate, useLocation } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { Form } from '../components/Form'
import { Notice } from '../components/Notice'
import { TextField } from '../components/TextField'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function RegisterPage() {
  const { user, register } = useAuth()
  const { state } = useLocation()
  const text = useText()
  const status = useApi<{ data: { is_demo: boolean } }>('/status')
  usePageTitle(text.createAnAccount)

  if (user) return <Navigate to={state?.from ?? '/account'} replace />

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">{text.createAnAccount}</h1>

      {status.data?.data.is_demo && <Notice>{text.demoRegister}</Notice>}

      <Form onSubmit={register} submitLabel={text.createAccount}>
        {(errors) => (
          <>
            <TextField label={text.name} name="name" autoComplete="name" errors={errors.name} />
            <TextField label={text.email} name="email" type="email" autoComplete="email" errors={errors.email} />
            <TextField
              label={text.password}
              name="password"
              type="password"
              autoComplete="new-password"
              hint={text.passwordHint}
              errors={errors.password}
            />
          </>
        )}
      </Form>

      <p className="mt-6">
        {text.haveAccount}{' '}
        <Link to="/login" state={state} className="font-medium underline">
          {text.logIn}
        </Link>
      </p>
    </div>
  )
}
