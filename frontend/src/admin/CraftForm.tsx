import { useQueryClient } from '@tanstack/react-query'
import { Form } from '../components/Form'
import { SelectField } from '../components/SelectField'
import { TextField } from '../components/TextField'
import { api } from '../lib/api'
import { useLocale, useText } from '../text/locale'
import { CraftTextFields } from './CraftTextFields'
import { nameIn } from './nameIn'
import type { AdminCategory, AdminCraft } from './types'
import { WebAddressField } from './WebAddressField'

type Props = {
  categories: AdminCategory[]
  /** Without it, the form adds a new craft */
  craft?: AdminCraft
  onSaved?: (craft: AdminCraft) => void
}

export function CraftForm({ categories, craft, onSaved }: Props) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()

  async function save(values: Record<string, FormDataEntryValue>) {
    const { data } = await (craft
      ? api<{ data: AdminCraft }>(`/admin/products/${craft.id}`, {
          method: 'PATCH',
          // A form leaves out a checkbox that is not checked
          body: { ...values, is_published: 'is_published' in values },
        })
      : api<{ data: AdminCraft }>('/admin/products', { method: 'POST', body: values }))
    await queryClient.invalidateQueries()
    onSaved?.(data)
  }

  return (
    <Form onSubmit={save} submitLabel={text.save} savedMessage={text.saved}>
      {(errors) => (
        <>
          <CraftTextFields texts={craft} errors={errors} />
          <div className="grid gap-5 sm:grid-cols-2">
            <SelectField
              label={text.category}
              name="category_id"
              defaultValue={craft?.category.id ?? ''}
              errors={errors.category_id}
            >
              <option value="">{text.choose}</option>
              {categories.map((category) => (
                <option key={category.id} value={category.id}>
                  {nameIn(locale, category)}
                </option>
              ))}
            </SelectField>
            <TextField
              label={text.priceInYen}
              name="price"
              inputMode="numeric"
              defaultValue={craft?.price}
              errors={errors.price}
            />
          </div>
          <WebAddressField value={craft?.slug} errors={errors.slug} />
          {craft && (
            <label className="flex items-center gap-3 py-2">
              <input type="checkbox" name="is_published" defaultChecked={craft.is_published} className="size-5" />
              {text.isVisible}
            </label>
          )}
        </>
      )}
    </Form>
  )
}
