import { Link, useSearchParams } from 'react-router'
import { nameIn } from '../../admin/nameIn'
import type { AdminIdea } from '../../admin/types'
import { LoadError } from '../../components/LoadError'
import { Pagination } from '../../components/Pagination'
import { Tabs } from '../../components/Tabs'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { withQuery } from '../../lib/withQuery'
import { ProductPicture } from '../../products/ProductPicture'
import type { Page } from '../../products/types'
import { useLocale, useText } from '../../text/locale'

const STATUSES = ['open', 'planned', 'in_shop'] as const

export function IdeasPage() {
  const text = useText()
  const [params] = useSearchParams()
  const status = params.get('status')
  const page = params.get('page')
  const ideas = useApi<Page<AdminIdea>>(withQuery('/admin/product-ideas', { status, page }), {
    keepPrevious: true,
    alwaysFresh: true,
  })
  usePageTitle(text.ideas)

  const tabs = [null, ...STATUSES].map((name) => ({
    to: withQuery('/admin/ideas', { status: name }),
    label: name ? text.ideaStatus[name] : text.all,
    isCurrent: name === status,
  }))

  return (
    <>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-3xl font-bold">{text.ideas}</h1>
        <Link to="/admin/ideas/new" className="button-main">
          {text.addIdea}
        </Link>
      </div>
      <Tabs label={text.ideas} tabs={tabs} />

      <div className="mt-6">
        {ideas.isPending ? (
          <p role="status">{text.loading}</p>
        ) : ideas.isError ? (
          <LoadError error={ideas.error} onRetry={ideas.refetch} />
        ) : ideas.data.data.length === 0 ? (
          <p>{text.noIdeas}</p>
        ) : (
          <>
            <ul className="divide-y divide-stone-200 rounded-lg border border-stone-200 bg-white">
              {ideas.data.data.map((idea) => (
                <IdeaRow key={idea.id} idea={idea} />
              ))}
            </ul>
            <Pagination
              current={ideas.data.meta.current_page}
              last={ideas.data.meta.last_page}
              addressOf={(page) => withQuery('/admin/ideas', { status, page })}
            />
          </>
        )}
      </div>
    </>
  )
}

function IdeaRow({ idea }: { idea: AdminIdea }) {
  const text = useText()

  return (
    <li className="relative flex items-center gap-4 p-4 hover:bg-stone-50">
      <div className="w-16 shrink-0">
        <ProductPicture picture={idea.image && { ...idea.image, alt: '' }} origin={idea.origin} size="small" />
      </div>
      <div className="min-w-0 grow">
        <h2 className="font-sans font-semibold">
          <Link to={`/admin/ideas/${idea.id}`} className="after:absolute after:inset-0 hover:underline">
            {nameIn(useLocale(), idea)}
          </Link>
        </h2>
        <p className="flex flex-wrap gap-x-4 text-stone-700">
          <span>{text.votes(idea.votes_count)}</span>
          <span>{text.ideaStatus[idea.status]}</span>
        </p>
      </div>
    </li>
  )
}
