import { useState } from 'react'
import { Link } from 'react-router'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'
import { api } from '../lib/api'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function ForgotPasswordPage() {
  const text = useText()
  const [isSent, setIsSent] = useState(false)
  usePageTitle(text.forgotPassword)

  async function send(values: Record<string, FormDataEntryValue>) {
    await api('/auth/forgot-password', { method: 'POST', body: values })
    setIsSent(true)
  }

  return (
    <div className="mx-auto max-w-md">
      <h1 className="mb-6 text-3xl font-bold">{text.forgotPassword}</h1>

      {isSent ? (
        // Doesn't say if there is such an account, because strangers can ask too
        <p role="status">{text.linkSent}</p>
      ) : (
        <>
          <p className="mb-5">{text.forgotPasswordNote}</p>
          <Form onSubmit={send} submitLabel={text.sendLink}>
            {(errors) => (
              <TextField label={text.email} name="email" type="email" autoComplete="email" errors={errors.email} />
            )}
          </Form>
        </>
      )}

      <p className="mt-6">
        <Link to="/login" className="font-medium underline">
          {text.backToLogin}
        </Link>
      </p>
    </div>
  )
}
