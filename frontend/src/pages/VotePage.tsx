import { useSearchParams } from 'react-router'
import { LoadError } from '../components/LoadError'
import { Pagination } from '../components/Pagination'
import { Tabs } from '../components/Tabs'
import { IdeaCard } from '../ideas/IdeaCard'
import type { Idea } from '../ideas/types'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { withQuery } from '../lib/withQuery'
import type { Page } from '../products/types'
import { useText } from '../text/locale'

export function VotePage() {
  const text = useText()
  const [params] = useSearchParams()
  const isInShop = params.get('status') === 'in_shop'
  const status = isInShop ? 'in_shop' : null
  const ideas = useApi<Page<Idea>>(withQuery('/product-ideas', { status, page: params.get('page') }), { keepPrevious: true, isPersonal: true })
  usePageTitle(text.voteTitle)

  const tabs = [
    { to: '/vote', label: text.voteNow, isCurrent: !isInShop },
    { to: '/vote?status=in_shop', label: text.alreadyInShop, isCurrent: isInShop },
  ]

  return (
    <>
      <h1 className="text-3xl font-bold sm:text-4xl">{text.voteTitle}</h1>
      <p className="mt-3 max-w-prose text-stone-700">{text.voteIntro}</p>

      <div className="mt-6 mb-8">
        <Tabs label={text.voteTitle} tabs={tabs} />
      </div>

      {ideas.isPending ? (
        // As tall as the list, or the footer would jump down
        <p role="status" className="min-h-screen">
          {text.loading}
        </p>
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
            addressOf={(page) => withQuery('/vote', { status, page })}
          />
        </>
      )}
    </>
  )
}
