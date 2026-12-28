import { Link, useLocation, useNavigate } from 'react-router'
import { useAuth } from '../auth/auth-context'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'
import { api } from '../lib/api'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function ResetPasswordPage() {
  const text = useText()
  const { leave } = useAuth()
  const navigate = useNavigate()
  usePageTitle(text.chooseNewPassword)

  // The link in the email has these after the "#", which browsers never send to a server
  const link = new URLSearchParams(useLocation().hash.slice(1))
  const token = link.get('token')
  const email = link.get('email')

  async function save({ password }: Record<string, FormDataEntryValue>) {
    await api('/auth/reset-password', { method: 'POST', body: { token, email, password } })
    // The new password has logged out all devices, this one too
    leave()
    // Also takes the used link out of the history
    await navigate('/login', { replace: true, state: { hasNewPassword: true } })
  }

  const badLink = (message: string) => (
    <p role="alert" className="rounded-lg border border-red-700 bg-red-50 p-3 text-red-800">
      {message}{' '}
      <Link to="/forgot-password" className="font-medium underline">
        {text.askForNewLink}
      </Link>
    </p>
  )

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">{text.chooseNewPassword}</h1>

      {!token || !email ? (
        badLink(text.linkIncomplete)
      ) : (
        <>
          <p className="mb-5 wrap-anywhere">{text.forAccount(email)}</p>
          <Form onSubmit={save} submitLabel={text.savePassword}>
            {(errors) => (
              <>
                {(errors.token ?? errors.email) && badLink((errors.token ?? errors.email)!.join(' '))}
                <TextField
                  label={text.newPassword}
                  name="password"
                  type="password"
                  autoComplete="new-password"
                  hint={text.passwordHint}
                  errors={errors.password}
                />
              </>
            )}
          </Form>
        </>
      )}
    </div>
  )
}
