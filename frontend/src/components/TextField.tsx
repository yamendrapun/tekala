import { useId, type ComponentProps } from 'react'

type Props = Omit<ComponentProps<'input'>, 'id'> & {
  label: string
  hint?: string
  errors?: string[]
}

export function TextField({ label, hint, errors, ...input }: Props) {
  const id = useId()
  const isWrong = errors !== undefined
  const description = errors?.join(' ') ?? hint

  return (
    <div>
      <label htmlFor={id} className="block font-medium">
        {label}
      </label>
      <input
        {...input}
        id={id}
        aria-invalid={isWrong}
        aria-describedby={description && `${id}-description`}
        className={`mt-1 w-full rounded-lg border bg-white px-3 py-2.5 ${isWrong ? 'border-red-700' : 'border-stone-400'}`}
      />
      {description && (
        <p id={`${id}-description`} className={`mt-1 text-sm ${isWrong ? 'text-red-700' : 'text-stone-600'}`}>
          {description}
        </p>
      )}
    </div>
  )
}
