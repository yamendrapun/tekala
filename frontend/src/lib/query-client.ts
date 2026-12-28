import { QueryClient } from '@tanstack/react-query'
import { ApiError } from './api'

export const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      // Going back to a page within a minute shows it at once
      staleTime: 60_000,
      // Asking again only helps when the server had a problem, not when a craft doesn't exist
      retry: (failures, error) => failures < 2 && !(error instanceof ApiError && error.status < 500),
    },
  },
})
