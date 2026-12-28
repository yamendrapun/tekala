import { useId, type ComponentProps } from 'react'

type Props = Omit<ComponentProps<'select'>, 'id'> & {
  label: string
  errors?: string[]
}

export function SelectField({ label, errors, ...select }: Props) {
  const id = useId()
  const isWrong = errors !== undefined

  return (
    <div>
      <label htmlFor={id} className="block font-medium">
        {label}
      </label>
      <select
        {...select}
        id={id}
        aria-invalid={isWrong}
        aria-describedby={isWrong ? `${id}-description` : undefined}
        className={`mt-1 w-full rounded-lg border bg-white px-3 py-2.5 ${isWrong ? 'border-red-700' : 'border-stone-400'}`}
      />
      {isWrong && (
        <p id={`${id}-description`} className="mt-1 text-sm text-red-700">
          {errors.join(' ')}
        </p>
      )}
    </div>
  )
}
