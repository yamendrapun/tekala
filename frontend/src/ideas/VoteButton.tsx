import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link, useLocation } from 'react-router'
import { ErrorNote } from '../components/ErrorNote'
import { api } from '../lib/api'
import type { Page, ProductDetail } from '../products/types'
import { useText } from '../text/locale'
import type { Idea } from './types'

/** The number of votes, and the button to vote or to take the vote back. */
export function VoteButton({ idea }: { idea: Idea }) {
  const text = useText()
  const { pathname, search } = useLocation()
  const queryClient = useQueryClient()
  const vote = useMutation({
    mutationFn: () => api<{ data: Idea }>(`/product-ideas/${idea.id}/vote`, { method: idea.has_voted ? 'DELETE' : 'PUT' }),
    onSuccess: ({ data }) => showVotes(data),
    // Voting may be over, because the craft has just arrived
    onError: () => queryClient.invalidateQueries({ predicate: hasIdeas }),
  })

  /**
   * Changes only the numbers. A new list from the API would have another order, and the
   * card would jump away from under the mouse.
   */
  function showVotes({ id, votes_count, has_voted }: Idea) {
    const update = (old: Idea) => (old.id === id ? { ...old, votes_count, has_voted } : old)

    queryClient.setQueriesData<Page<Idea>>({ predicate: ({ queryKey }) => isList(queryKey) }, (list) =>
      list && { ...list, data: list.data.map(update) },
    )
    queryClient.setQueriesData<{ data: ProductDetail }>({ predicate: ({ queryKey }) => isCraft(queryKey) }, (craft) =>
      craft?.data.product_idea ? { data: { ...craft.data, product_idea: update(craft.data.product_idea) } } : craft,
    )
  }

  return (
    <div>
      <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <p className="font-medium">{text.votes(idea.votes_count)}</p>
        {idea.has_voted === null ? (
          <Link to="/login" state={{ from: pathname + search }} className="py-2.5 font-medium underline">
            {text.logInToVote}
          </Link>
        ) : (
          <button
            type="button"
            aria-pressed={idea.has_voted}
            aria-label={text.voteFor(idea.name)}
            aria-disabled={vote.isPending}
            onClick={() => !vote.isPending && vote.mutate()}
            className="min-w-28 rounded-lg border border-orange-900 bg-white px-5 py-2.5 font-semibold text-orange-900 hover:bg-orange-50 aria-disabled:opacity-60 aria-pressed:bg-orange-900 aria-pressed:text-white"
          >
            {idea.has_voted ? text.voted : text.vote}
          </button>
        )}
      </div>
      {vote.isError && (
        <div className="mt-3">
          <ErrorNote error={vote.error} />
        </div>
      )}
    </div>
  )
}

const isList = ([path]: readonly unknown[]) => String(path).startsWith('/product-ideas')
// Not the reviews of a craft, which have a longer address
const isCraft = ([path]: readonly unknown[]) => /^\/products\/[^/?]+$/.test(String(path))
const hasIdeas = ({ queryKey }: { queryKey: readonly unknown[] }) => isList(queryKey) || isCraft(queryKey)
