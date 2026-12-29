import { useAuth } from '../auth/auth-context'
import { Notice } from './Notice'

/** Only for the shared accounts of the live demo, so that nobody is surprised by an error later */
export function DemoNote({ children }: { children: string }) {
  const { user } = useAuth()

  if (!user?.is_demo) return null

  return <Notice>{children}</Notice>
}
