import { useAuth } from '../auth/auth-context'

/** Only for the shared accounts of the live demo, so that nobody is surprised by an error later */
export function DemoNote({ children }: { children: string }) {
  const { user } = useAuth()

  if (!user?.is_demo) return null

  return <p className="mb-6 rounded-lg border border-orange-900 bg-orange-50 p-3">{children}</p>
}
