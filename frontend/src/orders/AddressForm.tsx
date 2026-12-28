import { useQueryClient } from '@tanstack/react-query'
import { Form } from '../components/Form'
import { SelectField } from '../components/SelectField'
import { TextField } from '../components/TextField'
import { api } from '../lib/api'
import { useLocale, useText } from '../text/locale'
import { prefectures } from './prefectures'
import type { Address } from './types'

type Props = {
  /** Without it, the form adds a new address */
  address?: Address
  onSaved: (address: Address) => void
  onCancel?: () => void
}

export function AddressForm({ address, onSaved, onCancel }: Props) {
  const text = useText()
  const locale = useLocale()
  const queryClient = useQueryClient()

  async function save(values: Record<string, FormDataEntryValue>) {
    const { data } = await (address
      ? api<{ data: Address }>(`/addresses/${address.id}`, { method: 'PATCH', body: values })
      : api<{ data: Address }>('/addresses', { method: 'POST', body: values }))
    await queryClient.invalidateQueries({ queryKey: ['/addresses'] })
    onSaved(data)
  }

  return (
    <>
      <Form onSubmit={save} submitLabel={text.saveAddress}>
        {(errors) => (
          <>
            <TextField
              label={text.name}
              name="name"
              autoComplete="shipping name"
              defaultValue={address?.name}
              errors={errors.name}
            />
            <div className="grid gap-5 sm:grid-cols-2">
              <TextField
                label={text.postalCode}
                name="postal_code"
                inputMode="numeric"
                autoComplete="shipping postal-code"
                defaultValue={address?.postal_code}
                hint={text.postalCodeHint}
                errors={errors.postal_code}
              />
              <SelectField
                label={text.prefecture}
                name="prefecture"
                autoComplete="shipping address-level1"
                defaultValue={address?.prefecture ?? ''}
                errors={errors.prefecture}
              >
                <option value="">{text.choose}</option>
                {prefectures.map((prefecture) => (
                  <option key={prefecture.ja} value={prefecture.ja}>
                    {prefecture[locale]}
                  </option>
                ))}
              </SelectField>
            </div>
            <TextField
              label={text.city}
              name="city"
              autoComplete="shipping address-level2"
              defaultValue={address?.city}
              errors={errors.city}
            />
            <TextField
              label={text.line1}
              name="line1"
              autoComplete="shipping address-line1"
              defaultValue={address?.line1}
              errors={errors.line1}
            />
            <TextField
              label={text.line2}
              name="line2"
              autoComplete="shipping address-line2"
              defaultValue={address?.line2 ?? ''}
              errors={errors.line2}
            />
            <TextField
              label={text.phone}
              name="phone"
              type="tel"
              autoComplete="shipping tel"
              defaultValue={address?.phone}
              errors={errors.phone}
            />
          </>
        )}
      </Form>
      {onCancel && (
        <button type="button" onClick={onCancel} className="mt-3 w-full py-2.5 underline">
          {text.doNotSave}
        </button>
      )}
    </>
  )
}
