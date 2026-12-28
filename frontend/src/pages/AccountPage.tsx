import { useQueryClient } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useNavigate } from 'react-router'
import { Form } from '../components/Form'
import { LoadError } from '../components/LoadError'
import { SelectField } from '../components/SelectField'
import { TextField } from '../components/TextField'
import { api, type User } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { useText } from '../text/locale'

export function AccountPage() {
  const text = useText()
  const me = useApi<{ data: User }>('/me')
  usePageTitle(text.myAccount)

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.myAccount}</h1>

      {me.isPending ? (
        <p role="status">{text.loading}</p>
      ) : me.isError ? (
        <LoadError error={me.error} onRetry={me.refetch} />
      ) : (
        <Settings user={me.data.data} />
      )}
    </>
  )
}

function Settings({ user }: { user: User }) {
  const text = useText()
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  async function save(changes: Record<string, FormDataEntryValue>) {
    await api('/me', { method: 'PATCH', body: changes })
    await queryClient.invalidateQueries({ queryKey: ['/me'] })
  }

  async function deleteAccount(values: Record<string, FormDataEntryValue>) {
    await api('/me', { method: 'DELETE', body: values })
    // That page ends the login. Without a login, this page would lead to the login page.
    await navigate('/goodbye', { replace: true, state: { isDeleted: true } })
  }

  const currentPassword = (errors?: string[]) => (
    <TextField
      label={text.currentPassword}
      name="current_password"
      type="password"
      autoComplete="current-password"
      errors={errors}
    />
  )

  return (
    <div className="max-w-xl space-y-4">
      <section className="rounded-lg border border-stone-200 bg-white p-5">
        <Form onSubmit={save} submitLabel={text.save} savedMessage={text.saved}>
          {(errors) => (
            <>
              <TextField label={text.name} name="name" autoComplete="name" defaultValue={user.name} errors={errors.name} />
              <SelectField label={text.emailLanguage} name="locale" defaultValue={user.locale} errors={errors.locale}>
                <option value="en">English</option>
                <option value="ja">日本語</option>
              </SelectField>
            </>
          )}
        </Form>
      </section>

      <Fold title={text.changeEmail}>
        <p>{text.currentEmail(user.email)}</p>
        <Form onSubmit={save} submitLabel={text.changeEmail} savedMessage={text.saved}>
          {(errors) => (
            <>
              <TextField label={text.newEmail} name="email" type="email" autoComplete="email" errors={errors.email} />
              {currentPassword(errors.current_password)}
            </>
          )}
        </Form>
      </Fold>

      <Fold title={text.changePassword}>
        <p>{text.logsOutOthers}</p>
        <Form onSubmit={save} submitLabel={text.changePassword} savedMessage={text.saved}>
          {(errors) => (
            <>
              {currentPassword(errors.current_password)}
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
      </Fold>

      <Fold title={text.deleteAccount}>
        <p>{text.deleteAccountNote}</p>
        <Form onSubmit={deleteAccount} submitLabel={text.deleteForever} isDangerous>
          {(errors) => currentPassword(errors.current_password)}
        </Form>
      </Fold>
    </div>
  )
}

function Fold({ title, children }: { title: string; children: ReactNode }) {
  return (
    <details className="rounded-lg border border-stone-200 bg-white">
      <summary className="cursor-pointer p-5 font-semibold">{title}</summary>
      <div className="space-y-5 px-5 pb-5">{children}</div>
    </details>
  )
}
