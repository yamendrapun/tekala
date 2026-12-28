import { useQuery } from '@tanstack/react-query'
import { api } from '../lib/api'

type Status = { data: { name: string; status: string } }

export function HomePage() {
  const status = useQuery({
    queryKey: ['status'],
    queryFn: ({ signal }) => api<Status>('/status', { signal }),
  })

  return (
    <>
      <h1 className="text-3xl font-bold">Made by hand in Nepal and Japan</h1>
      <p className="mt-3 text-stone-700">The shop is being built.</p>

      {/* Shows that the website, the API and the database are connected. Makes room for the crafts later. */}
      <p role="status" className="mt-8 rounded-lg border border-stone-200 bg-white p-4">
        {status.isPending && 'Connecting to the API...'}
        {status.isError && 'The API does not answer.'}
        {status.isSuccess && 'The API and the database work.'}
      </p>
    </>
  )
}
