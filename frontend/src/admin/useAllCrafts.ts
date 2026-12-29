import { useQuery } from '@tanstack/react-query'
import { api } from '../lib/api'
import type { Page } from '../products/types'
import type { AdminCraft } from './types'

/** For a list to choose from, which must not leave out the older crafts */
export function useAllCrafts() {
  return useQuery({
    queryKey: ['all crafts'],
    queryFn: async ({ signal }) => {
      const crafts: AdminCraft[] = []

      for (let page = 1, last = 1; page <= last; page++) {
        const { data, meta } = await api<Page<AdminCraft>>(`/admin/products?per_page=50&page=${page}`, { signal })
        crafts.push(...data)
        last = meta.last_page
      }

      return crafts
    },
  })
}
