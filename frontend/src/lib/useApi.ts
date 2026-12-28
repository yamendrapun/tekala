import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { useLocale } from '../text/locale'
import { api } from './api'

/** Reads from the API. The answer is kept for each address and language. */
export function useApi<T>(path: string, options: { keepPrevious?: boolean } = {}) {
  const locale = useLocale()

  return useQuery({
    queryKey: [path, locale],
    queryFn: ({ signal }) => api<T>(path, { signal }),
    placeholderData: options.keepPrevious ? keepPreviousData : undefined,
  })
}
