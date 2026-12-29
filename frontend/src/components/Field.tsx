import { useId, type ReactNode } from 'react'

export type FieldProps = {
  label: string
  hint?: string
  errors?: string[]
}

type Input = {
  id: string
  'aria-invalid': boolean
  'aria-describedby': string | undefined
  className: string
}

/** The label, the hint and the errors around an input. The errors take the place of the hint. */
export function Field({ label, hint, errors, children }: FieldProps & { children: (input: Input) => ReactNode }) {
  const id = useId()
  const isWrong = errors !== undefined
  const description = errors?.join(' ') ?? hint

  return (
    <div>
      <label htmlFor={id} className="block font-medium">
        {label}
      </label>
      {children({
        id,
        'aria-invalid': isWrong,
        'aria-describedby': description && `${id}-description`,
        className: `mt-1 w-full rounded-lg border bg-white px-3 py-2.5 ${isWrong ? 'border-red-700' : 'border-stone-400'}`,
      })}
      {description && (
        <p id={`${id}-description`} className={`mt-1 text-sm ${isWrong ? 'text-red-700' : 'text-stone-600'}`}>
          {description}
        </p>
      )}
    </div>
  )
}
