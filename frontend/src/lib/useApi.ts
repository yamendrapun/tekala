import { keepPreviousData, useQuery, type Query } from '@tanstack/react-query'
import { useAuth } from '../auth/auth-context'
import { useLocale } from '../text/locale'
import { api } from './api'

type Options<T> = {
  keepPrevious?: boolean
  /** Asks again each time the page is opened, for things that change quickly */
  alwaysFresh?: boolean
  /**
   * For a public page that shows more to a logged-in customer. Waits until the login is known,
   * and asks again when somebody logs in.
   */
  isPersonal?: boolean
  /** Asks again after so many milliseconds */
  refetchInterval?: (state: { data: T | undefined }) => number | false
}

/** Reads from the API. The answer is kept for each address and language. */
export function useApi<T>(path: string, options: Options<T> = {}) {
  const locale = useLocale()
  const { user, isLoading } = useAuth()
  const { refetchInterval, isPersonal } = options

  return useQuery({
    queryKey: isPersonal ? [path, locale, user?.id ?? 'visitor'] : [path, locale],
    enabled: !(isPersonal && isLoading),
    queryFn: ({ signal }) => api<T>(path, { signal }),
    placeholderData: options.keepPrevious ? keepPreviousData : undefined,
    ...(options.alwaysFresh && { staleTime: 0 }),
    refetchInterval: refetchInterval && ((query: Query<T>) => refetchInterval({ data: query.state.data })),
  })
}
