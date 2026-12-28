import { createContext, use } from 'react'
import type { User } from '../lib/api'

export type Auth = {
  /** Null for a visitor who is not logged in */
  user: User | null
  /** True while the page finds out if the customer is still logged in */
  isLoading: boolean
  logIn: (form: unknown) => Promise<void>
  register: (form: unknown) => Promise<void>
  logOut: () => Promise<void>
  /** For when the API has ended the login already, for example with the account */
  leave: () => void
}

export const AuthContext = createContext<Auth | null>(null)

export function useAuth(): Auth {
  const auth = use(AuthContext)
  if (auth === null) throw new Error('useAuth() only works inside <AuthProvider>.')
  return auth
}
