import { useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { CategoryForm } from '../../admin/CategoryForm'
import { nameIn } from '../../admin/nameIn'
import type { AdminCategory } from '../../admin/types'
import { ConfirmButton } from '../../components/ConfirmButton'
import { LoadError } from '../../components/LoadError'
import { api } from '../../lib/api'
import { useApi } from '../../lib/useApi'
import { usePageTitle } from '../../lib/usePageTitle'
import { useLocale, useText } from '../../text/locale'

export function CategoriesPage() {
  const text = useText()
  const categories = useApi<{ data: AdminCategory[] }>('/admin/categories', { alwaysFresh: true })
  usePageTitle(text.categories)

  return (
    <>
      <h1 className="mb-6 text-3xl font-bold">{text.categories}</h1>

      {categories.isPending ? (
        <p role="status">{text.loading}</p>
      ) : categories.isError ? (
        <LoadError error={categories.error} onRetry={categories.refetch} />
      ) : (
        <CategoryList categories={categories.data.data} />
      )}
    </>
  )
}

function CategoryList({ categories }: { categories: AdminCategory[] }) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()
  // One form at a time, so that nobody forgets to save the other one
  const [open, setOpen] = useState<number | 'new' | null>(null)
  const close = () => setOpen(null)

  async function remove(category: AdminCategory) {
    await api(`/admin/categories/${category.id}`, { method: 'DELETE' })
    await queryClient.invalidateQueries()
  }

  return (
    <div className="max-w-2xl space-y-4">
      <ul className="space-y-4">
        {categories.map((category) => {
          const name = nameIn(locale, category)

          return (
            <li key={category.id} className="rounded-lg border border-stone-200 bg-white p-5">
              {open === category.id ? (
                <CategoryForm category={category} onClose={close} />
              ) : (
                <>
                  <h2 className="font-sans font-semibold">{name}</h2>
                  <p className="text-stone-700">{text.craftsFound(category.products_count ?? 0)}</p>
                  <div className="flex flex-wrap gap-x-6">
                    <button
                      type="button"
                      aria-label={`${text.change}: ${name}`}
                      onClick={() => setOpen(category.id)}
                      className="py-2.5 text-stone-700 underline"
                    >
                      {text.change}
                    </button>
                    <ConfirmButton
                      label={text.remove}
                      fullLabel={`${text.remove}: ${name}`}
                      question={text.reallyDeleteCategory}
                      yes={text.yesDelete}
                      onConfirm={() => remove(category)}
                    />
                  </div>
                </>
              )}
            </li>
          )
        })}
      </ul>

      {open === 'new' ? (
        <section className="rounded-lg border border-stone-200 bg-white p-5">
          <h2 className="mb-4 text-xl font-bold">{text.newCategory}</h2>
          <CategoryForm onClose={close} />
        </section>
      ) : (
        <button type="button" onClick={() => setOpen('new')} className="button-main">
          {text.addCategory}
        </button>
      )}
    </div>
  )
}
