import type { ComponentProps } from 'react'
import { Field, type FieldProps } from './Field'

type Props = Omit<ComponentProps<'textarea'>, 'id'> & FieldProps

export function TextAreaField({ label, hint, errors, ...textarea }: Props) {
  return (
    <Field label={label} hint={hint} errors={errors}>
      {(field) => <textarea {...textarea} {...field} />}
    </Field>
  )
}
