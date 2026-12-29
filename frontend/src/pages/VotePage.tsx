import { Link, useSearchParams } from 'react-router'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { IdeaCard } from '../ideas/IdeaCard'
import type { Idea } from '../ideas/types'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import type { Page } from '../products/types'
import { useText } from '../text/locale'

export function VotePage() {
  const text = useText()
  const [params] = useSearchParams()
  const isInShop = params.get('status') === 'in_shop'
  const page = Number(params.get('page')) || 1
  const ideas = useApi<Page<Idea>>(`/product-ideas${queryOf(isInShop, page)}`, { keepPrevious: true, isPersonal: true })
  usePageTitle(text.voteTitle)

  const tabs = [
    { isInShop: false, label: text.voteNow },
    { isInShop: true, label: text.alreadyInShop },
  ]

  return (
    <>
      <h1 className="text-3xl font-bold sm:text-4xl">{text.voteTitle}</h1>
      <p className="mt-3 max-w-prose text-stone-700">{text.voteIntro}</p>

      <nav aria-label={text.voteTitle} className="mt-6 mb-8 border-b border-stone-200">
        <ul className="flex flex-wrap gap-x-6">
          {tabs.map((tab) => (
            <li key={tab.label}>
              <Link
                to={`/vote${queryOf(tab.isInShop)}`}
                aria-current={tab.isInShop === isInShop ? 'page' : undefined}
                className="block py-3 hover:underline aria-[current=page]:font-semibold aria-[current=page]:text-orange-900"
              >
                {tab.label}
              </Link>
            </li>
          ))}
        </ul>
      </nav>

      {ideas.isPending ? (
        <p role="status">{text.loading}</p>
      ) : ideas.isError ? (
        <LoadError error={ideas.error} onRetry={ideas.refetch} />
      ) : ideas.data.data.length === 0 ? (
        <p>{isInShop ? text.noneArrived : text.noIdeas}</p>
      ) : (
        <>
          <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {ideas.data.data.map((idea) => (
              <li key={idea.id}>
                <IdeaCard idea={idea} />
              </li>
            ))}
          </ul>
          <Pagination
            current={ideas.data.meta.current_page}
            last={ideas.data.meta.last_page}
            addressOf={(page) => `/vote${queryOf(isInShop, page)}`}
          />
        </>
      )}
    </>
  )
}

/** The same for the page and for the API */
function queryOf(isInShop: boolean, page = 1): string {
  const query = new URLSearchParams({ ...(isInShop && { status: 'in_shop' }), ...(page > 1 && { page: String(page) }) })
  return query.size ? `?${query}` : ''
}
