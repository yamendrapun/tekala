import { Link, Outlet, useLocation, useParams } from 'react-router'
import { nameIn } from '../admin/nameIn'
import type { AdminCraft } from '../admin/types'
import { LoadError } from '../components/LoadError'
import { Tabs } from '../components/Tabs'
import { ApiError } from '../lib/api'
import { useApi } from '../lib/useApi'
import { usePageTitle } from '../lib/usePageTitle'
import { NotFoundPage } from '../pages/NotFoundPage'
import { useLocale, useText } from '../text/locale'

/** One craft of the admin, with its details, pictures and stock on their own pages */
export function CraftLayout() {
  const text = useText()
  const { id = '' } = useParams()
  const craft = useApi<{ data: AdminCraft }>(`/admin/products/${encodeURIComponent(id)}`, { alwaysFresh: true })

  if (craft.isPending) return <p role="status">{text.loading}</p>
  if (craft.error instanceof ApiError && craft.error.status === 404) return <NotFoundPage />
  if (craft.isError) return <LoadError error={craft.error} onRetry={craft.refetch} />

  return <Craft craft={craft.data.data} />
}

function Craft({ craft }: { craft: AdminCraft }) {
  const text = useText()
  const name = nameIn(useLocale(), craft)
  const { pathname } = useLocation()
  usePageTitle(name)

  const address = `/admin/crafts/${craft.id}`
  const tabs = [
    { to: address, label: text.details },
    { to: `${address}/pictures`, label: text.pictures },
    { to: `${address}/stock`, label: text.stock },
  ].map((tab) => ({ ...tab, isCurrent: tab.to === pathname }))

  return (
    <div className="max-w-2xl">
      <Link to="/admin/crafts" className="underline">
        {text.crafts}
      </Link>
      <h1 className="mt-1 text-3xl font-bold">{name}</h1>
      <p className="mt-2 mb-4 flex flex-wrap gap-x-5">
        <span className="font-medium">{craft.is_published ? text.visible : text.hidden}</span>
        <span>{text.stockCount(craft.stock)}</span>
        {craft.is_published && (
          <Link to={`/products/${craft.slug}`} className="underline">
            {text.seeInShop}
          </Link>
        )}
      </p>
      <Tabs label={name} tabs={tabs} />
      <div className="mt-6">
        {/* The key starts the forms again for another craft */}
        <Outlet key={craft.id} context={craft} />
      </div>
    </div>
  )
}
