import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { CraftForm } from '../../admin/CraftForm'
import type { AdminCategory } from '../../admin/types'
import { useCraft } from '../../admin/useCraft'
import { ConfirmButton } from '../../components/ConfirmButton'
import { LoadError } from '../../components/LoadError'
import { api } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { useText } from '../../text/locale'

export function CraftPage() {
  const text = useText()
  const craft = useCraft()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const categories = useApi<{ data: AdminCategory[] }>('/admin/categories')

  async function remove() {
    await api(`/admin/products/${craft.id}`, { method: 'DELETE' })
    // Not at once, because this page would ask for the craft that is gone
    await queryClient.invalidateQueries({ refetchType: 'none' })
    navigate('/admin/crafts', { replace: true })
  }

  if (categories.isPending) return <p role="status">{text.loading}</p>
  if (categories.isError) return <LoadError error={categories.error} onRetry={categories.refetch} />

  return (
    <>
      <CraftForm categories={categories.data.data} craft={craft} />
      <div className="mt-8 border-t border-stone-200 pt-4">
        <ConfirmButton
          label={text.deleteCraft}
          question={text.reallyDeleteCraft}
          yes={text.yesDelete}
          onConfirm={remove}
        />
      </div>
    </>
  )
}
