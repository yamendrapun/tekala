import { Link, useNavigate, useSearchParams } from 'react-router'
import { nameIn } from '../../admin/nameIn'
import type { AdminCraft } from '../../admin/types'
import { LoadError } from '../../components/LoadError'
import { Pagination } from '../../components/Pagination'
import { SearchBox } from '../../components/SearchBox'
import { Tabs } from '../../components/Tabs'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { withQuery } from '../../lib/withQuery'
import { yen } from '../../products/price'
import { ProductPicture } from '../../products/ProductPicture'
import type { Page } from '../../products/types'
import { useLocale, useText } from '../../text/locale'

export function CraftsPage() {
  const text = useText()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const search = params.get('search')
  const is_published = params.get('is_published')
  const sort = params.get('sort')
  const page = params.get('page')
  const crafts = useApi<Page<AdminCraft>>(withQuery('/admin/products', { is_published, sort, search, page }), {
    keepPrevious: true,
    alwaysFresh: true,
  })
  usePageTitle(text.crafts)

  const tabs = [
    { label: text.all },
    { label: text.visible, is_published: '1' },
    { label: text.hidden, is_published: '0' },
    { label: text.lowestStock, sort: 'stock' },
  ].map(({ label, ...filter }) => ({
    to: withQuery('/admin/crafts', { ...filter, search }),
    label,
    isCurrent: (filter.is_published ?? null) === is_published && (filter.sort ?? null) === sort,
  }))

  return (
    <>
      <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 className="text-3xl font-bold">{text.crafts}</h1>
        <Link to="/admin/crafts/new" className="button-main">
          {text.addCraft}
        </Link>
      </div>

      <SearchBox
        label={text.searchCrafts}
        value={search}
        onSearch={(words) => navigate(withQuery('/admin/crafts', { is_published, sort, search: words }))}
      />
      <Tabs label={text.crafts} tabs={tabs} />

      <div className="mt-6">
        {crafts.isPending ? (
          <p role="status">{text.loading}</p>
        ) : crafts.isError ? (
          <LoadError error={crafts.error} onRetry={crafts.refetch} />
        ) : (
          <>
            <p role="status" className="mb-4">
              {text.craftsFound(crafts.data.meta.total)}
            </p>
            <ul className="divide-y divide-stone-200 rounded-lg border border-stone-200 bg-white empty:hidden">
              {crafts.data.data.map((craft) => (
                <CraftRow key={craft.id} craft={craft} />
              ))}
            </ul>
            <Pagination
              current={crafts.data.meta.current_page}
              last={crafts.data.meta.last_page}
              addressOf={(page) => withQuery('/admin/crafts', { is_published, sort, search, page })}
            />
          </>
        )}
      </div>
    </>
  )
}

function CraftRow({ craft }: { craft: AdminCraft }) {
  const text = useText()
  const [picture] = craft.images

  return (
    <li className="relative flex items-center gap-4 p-4 hover:bg-stone-50">
      <div className="w-16 shrink-0">
        <ProductPicture picture={picture ? { ...picture, alt: '' } : null} origin={craft.origin} size="small" />
      </div>
      <div className="min-w-0 grow">
        <h2 className="font-sans font-semibold">
          <Link to={`/admin/crafts/${craft.id}`} className="after:absolute after:inset-0 hover:underline">
            {nameIn(useLocale(), craft)}
          </Link>
        </h2>
        <p className="flex flex-wrap gap-x-4 text-stone-700">
          <span>{yen(craft.price)}</span>
          <span className={craft.stock === 0 ? 'font-semibold text-red-800' : ''}>{text.stockCount(craft.stock)}</span>
          {!craft.is_published && <span className="font-semibold text-orange-900">{text.hidden}</span>}
        </p>
      </div>
    </li>
  )
}
