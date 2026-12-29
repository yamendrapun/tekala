import type { ComponentProps } from 'react'
import { Field, type FieldProps } from './Field'

type Props = Omit<ComponentProps<'select'>, 'id'> & FieldProps

export function SelectField({ label, hint, errors, ...select }: Props) {
  return (
    <Field label={label} hint={hint} errors={errors}>
      {(field) => <select {...select} {...field} />}
    </Field>
  )
}
