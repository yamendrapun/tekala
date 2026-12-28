import type { FormEvent } from 'react'
import { useApi } from '../lib/useApi'
import { useText } from '../text/locale'
import type { Filters } from './filters'
import type { Category } from './types'

type Props = {
  filters: Filters
  onChange: (changes: Filters) => void
}

export function FilterPanel({ filters, onChange }: Props) {
  const text = useText()
  const categories = useApi<{ data: Category[] }>('/categories')

  function applyPrice(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const form = new FormData(event.currentTarget)
    onChange({ min_price: String(form.get('min_price')), max_price: String(form.get('max_price')) })
  }

  return (
    <div className="space-y-7">
      <Choices
        label={text.country}
        name="origin"
        value={filters.origin}
        onChange={(origin) => onChange({ origin })}
        options={[
          { value: 'nepal', label: text.nepal },
          { value: 'japan', label: text.japan },
        ]}
      />

      {categories.data && (
        <Choices
          label={text.category}
          name="category"
          value={filters.category}
          onChange={(category) => onChange({ category })}
          options={categories.data.data.map(({ slug, name }) => ({ value: slug, label: name }))}
        />
      )}

      {/* The key empties the fields when the filters are cleared */}
      <form key={`${filters.min_price}-${filters.max_price}`} onSubmit={applyPrice}>
        <fieldset>
          <legend className="font-semibold">{text.price}</legend>
          <div className="mt-2 flex items-center gap-2">
            <PriceField name="min_price" label={text.lowestPrice} value={filters.min_price} />
            <span aria-hidden>–</span>
            <PriceField name="max_price" label={text.highestPrice} value={filters.max_price} />
          </div>
          <button type="submit" className="mt-3 w-full rounded-lg border border-stone-400 px-3 py-2 hover:bg-stone-100">
            {text.apply}
          </button>
        </fieldset>
      </form>

      <label className="flex items-center gap-2.5 py-1">
        <input
          type="checkbox"
          checked={filters.in_stock === '1'}
          onChange={(event) => onChange({ in_stock: event.target.checked ? '1' : undefined })}
          className="size-4.5 accent-orange-900"
        />
        {text.inStockOnly}
      </label>
    </div>
  )
}

type ChoicesProps = {
  label: string
  name: string
  value: string | undefined
  onChange: (value: string | undefined) => void
  options: { value: string; label: string }[]
}

function Choices({ label, name, value, onChange, options }: ChoicesProps) {
  const text = useText()

  return (
    <fieldset>
      <legend className="font-semibold">{label}</legend>
      <div className="mt-1">
        {[{ value: undefined, label: text.all }, ...options].map((option) => (
          <label key={option.label} className="flex items-center gap-2.5 py-1.5">
            <input
              type="radio"
              name={name}
              checked={value === option.value}
              onChange={() => onChange(option.value)}
              className="size-4.5 accent-orange-900"
            />
            {option.label}
          </label>
        ))}
      </div>
    </fieldset>
  )
}

function PriceField({ name, label, value }: { name: string; label: string; value: string | undefined }) {
  return (
    <input
      name={name}
      aria-label={label}
      defaultValue={value}
      inputMode="numeric"
      placeholder="¥"
      className="w-full min-w-0 rounded-lg border border-stone-400 bg-white px-3 py-2"
    />
  )
}
