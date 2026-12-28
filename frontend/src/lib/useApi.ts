import { keepPreviousData, useQuery, type Query } from '@tanstack/react-query'
import { useLocale } from '../text/locale'
import { api } from './api'

type Options<T> = {
  keepPrevious?: boolean
  /** Asks again each time the page is opened, for things that change quickly */
  alwaysFresh?: boolean
  /** Asks again after so many milliseconds */
  refetchInterval?: (state: { data: T | undefined }) => number | false
}

/** Reads from the API. The answer is kept for each address and language. */
export function useApi<T>(path: string, options: Options<T> = {}) {
  const locale = useLocale()
  const { refetchInterval } = options

  return useQuery({
    queryKey: [path, locale],
    queryFn: ({ signal }) => api<T>(path, { signal }),
    placeholderData: options.keepPrevious ? keepPreviousData : undefined,
    ...(options.alwaysFresh && { staleTime: 0 }),
    refetchInterval: refetchInterval && ((query: Query<T>) => refetchInterval({ data: query.state.data })),
  })
}
