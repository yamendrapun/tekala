import { Link, useNavigate } from 'react-router'
import { CraftForm } from '../../admin/CraftForm'
import type { AdminCategory } from '../../admin/types'
import { LoadError } from '../../components/LoadError'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { useText } from '../../text/locale'

export function NewCraftPage() {
  const text = useText()
  const navigate = useNavigate()
  const categories = useApi<{ data: AdminCategory[] }>('/admin/categories')
  usePageTitle(text.newCraft)

  return (
    <div className="max-w-2xl">
      <Link to="/admin/crafts" className="underline">
        {text.crafts}
      </Link>
      <h1 className="mt-1 mb-3 text-3xl font-bold">{text.newCraft}</h1>
      <p className="mb-6">{text.newCraftNote}</p>

      {categories.isPending ? (
        <p role="status">{text.loading}</p>
      ) : categories.isError ? (
        <LoadError error={categories.error} onRetry={categories.refetch} />
      ) : (
        <CraftForm
          categories={categories.data.data}
          onSaved={(craft) => navigate(`/admin/crafts/${craft.id}/pictures`, { replace: true })}
        />
      )}
    </div>
  )
}
