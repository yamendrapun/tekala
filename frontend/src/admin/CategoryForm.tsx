import { useQueryClient } from '@tanstack/react-query'
import { Form } from '../components/Form'
import { TextField } from '../components/TextField'
import { api } from '../lib/api'
import { useText } from '../text/locale'
import type { AdminCategory } from './types'
import { WebAddressField } from './WebAddressField'

type Props = {
  /** Without it, the form adds a new category */
  category?: AdminCategory
  onClose: () => void
}

export function CategoryForm({ category, onClose }: Props) {
  const text = useText()
  const queryClient = useQueryClient()

  async function save(values: Record<string, FormDataEntryValue>) {
    await (category
      ? api(`/admin/categories/${category.id}`, { method: 'PATCH', body: values })
      : api('/admin/categories', { method: 'POST', body: values }))
    await queryClient.invalidateQueries()
    onClose()
  }

  return (
    <>
      <Form onSubmit={save} submitLabel={text.save}>
        {(errors) => (
          <>
            <TextField
              label={text.categoryNameEn}
              name="name_en"
              lang="en"
              defaultValue={category?.name_en}
              errors={errors.name_en}
            />
            <TextField
              label={text.categoryNameJa}
              name="name_ja"
              lang="ja"
              defaultValue={category?.name_ja}
              errors={errors.name_ja}
            />
            <WebAddressField value={category?.slug} errors={errors.slug} />
            <TextField
              label={text.position}
              name="position"
              inputMode="numeric"
              defaultValue={category?.position ?? 0}
              hint={text.positionHint}
              errors={errors.position}
            />
          </>
        )}
      </Form>
      <button type="button" onClick={onClose} className="mt-3 w-full py-2.5 underline">
        {text.doNotSave}
      </button>
    </>
  )
}
