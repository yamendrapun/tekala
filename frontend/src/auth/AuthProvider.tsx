import { useQueryClient } from '@tanstack/react-query'
import { useCallback, useEffect, useMemo, useState, type ReactNode } from 'react'
import * as api from '../lib/api'
import { AuthContext, type Auth } from './auth-context'

// Not a secret, only a reminder that asking for a new token is worth it.
// Without it, every visitor would start with a failed request.
const HAS_LOGIN = 'tekala.has-login'

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient()
  const [user, setUser] = useState<api.User | null>(null)
  const [isLoading, setIsLoading] = useState(() => localStorage.getItem(HAS_LOGIN) !== null)

  const enter = useCallback((user: api.User) => {
    localStorage.setItem(HAS_LOGIN, '1')
    setUser(user)
  }, [])

  const leave = useCallback(() => {
    api.forgetToken()
    localStorage.removeItem(HAS_LOGIN)
    setUser(null)
    // The next person at this computer must not see the orders of the last one
    queryClient.clear()
  }, [queryClient])

  useEffect(() => {
    api.onLoggedOut(leave)

    if (localStorage.getItem(HAS_LOGIN) !== null) {
      api
        .refresh()
        .then(enter)
        // Not logged in any more, or offline. Either way, the shop works without a login.
        .catch(() => {})
        .finally(() => setIsLoading(false))
    }
  }, [enter, leave])

  const auth = useMemo<Auth>(
    () => ({
      user,
      isLoading,
      logIn: async (form) => enter(await api.logIn('/auth/login', form)),
      register: async (form) => enter(await api.logIn('/auth/register', form)),
      logOut: async () => {
        await api.logOut()
        leave()
      },
      leave,
    }),
    [user, isLoading, enter, leave],
  )

  return <AuthContext value={auth}>{children}</AuthContext>
}
