import type { ComponentProps } from 'react'
import { Field, type FieldProps } from './Field'

type Props = Omit<ComponentProps<'input'>, 'id'> & FieldProps

export function TextField({ label, hint, errors, ...input }: Props) {
  return (
    <Field label={label} hint={hint} errors={errors}>
      {(field) => <input {...input} {...field} />}
    </Field>
  )
}
