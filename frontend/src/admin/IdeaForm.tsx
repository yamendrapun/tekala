import { useQueryClient } from '@tanstack/react-query'
import { Form } from '../components/Form'
import { SelectField } from '../components/SelectField'
import { api } from '../lib/api'
import { useLocale, useText } from '../text/locale'
import { CraftTextFields } from './CraftTextFields'
import { nameIn } from './nameIn'
import type { AdminCraft, AdminIdea } from './types'

type Props = {
  crafts: AdminCraft[]
  /** Without it, the form adds a new idea */
  idea?: AdminIdea
  onSaved?: (idea: AdminIdea) => void
}

export function IdeaForm({ crafts, idea, onSaved }: Props) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()

  async function save(values: Record<string, FormDataEntryValue>) {
    const { data } = await (idea
      ? api<{ data: AdminIdea }>(`/admin/product-ideas/${idea.id}`, { method: 'PATCH', body: values })
      : api<{ data: AdminIdea }>('/admin/product-ideas', { method: 'POST', body: values }))
    await queryClient.invalidateQueries()
    onSaved?.(data)
  }

  return (
    <Form onSubmit={save} submitLabel={text.save} savedMessage={text.saved}>
      {(errors) => (
        <>
          <CraftTextFields texts={idea} errors={errors} />
          {/* Fixed once the voters have been told */}
          {idea?.status !== 'in_shop' && (
            <>
              <SelectField label={text.status} name="status" defaultValue={idea?.status ?? 'open'} errors={errors.status}>
                <option value="open">{text.ideaStatus.open}</option>
                <option value="planned">{text.ideaStatus.planned}</option>
              </SelectField>
              <SelectField
                label={text.linkedCraft}
                name="product_id"
                defaultValue={idea?.product_id ?? ''}
                hint={text.linkedCraftHint}
                errors={errors.product_id}
              >
                <option value="">{text.none}</option>
                {crafts.map((craft) => (
                  <option key={craft.id} value={craft.id}>
                    {nameIn(locale, craft)}
                  </option>
                ))}
              </SelectField>
            </>
          )}
        </>
      )}
    </Form>
  )
}
